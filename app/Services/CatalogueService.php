<?php

namespace App\Services;

use App\Models\ImageMenu;
use App\Models\Menu;
use App\Models\Plat;
use App\Repositories\Contrats\MenuRepositoryInterface;
use App\Repositories\PlatRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

// Menus, plats et photos : ce qui écrit dans plusieurs tables, ou dans une table et un fichier.
class CatalogueService
{
    // Photos ajoutées par l'équipe. Celles de départ, dans public/images, ne sont jamais effacées.
    private const DOSSIER = 'menus';

    private const ADRESSE_PUBLIQUE = 'storage/';

    public function __construct(private MenuRepositoryInterface $menus, private PlatRepository $plats) {}

    public function creerMenu(array $donnees, array $plats): Menu
    {
        return DB::transaction(fn () => $this->menus->creer($donnees, $plats));
    }

    // $stockAffiche : stock vu par l'employé. Un client a pu commander pendant la saisie.
    public function modifierMenu(int $id, array $donnees, array $plats, int $stockAffiche): void
    {
        DB::transaction(function () use ($id, $donnees, $plats, $stockAffiche) {
            $menu = $this->menus->verrouiller($id);

            if ((int) $donnees['stock_commandes'] === $stockAffiche) {
                $donnees['stock_commandes'] = $menu->stock_commandes;
            } elseif ($menu->stock_commandes !== $stockAffiche) {
                throw ValidationException::withMessages([
                    'stock_commandes' => "Le stock a changé pendant votre saisie : il est maintenant de {$menu->stock_commandes}. Vérifiez votre valeur, puis enregistrez.",
                ]);
            }

            $this->menus->modifier($menu, $donnees, $plats);
        });
    }

    // Renvoie vrai si le menu est supprimé, faux s'il est seulement désactivé.
    public function retirerMenu(int $id): bool
    {
        $photos = [];

        $supprime = DB::transaction(function () use ($id, &$photos) {
            $menu = $this->menus->verrouiller($id);

            if ($this->menus->dejaCommande($menu)) {
                $this->menus->changerActif($menu, false);

                return false;
            }

            $photos = $this->menus->photos($menu)->pluck('chemin')->all();
            $this->menus->supprimer($menu);

            return true;
        });

        array_map($this->effacerFichier(...), $photos);

        return $supprime;
    }

    public function creerPlat(array $donnees, array $allergenes): Plat
    {
        return DB::transaction(fn () => $this->plats->creer($donnees, $allergenes));
    }

    public function modifierPlat(Plat $plat, array $donnees, array $allergenes): void
    {
        DB::transaction(fn () => $this->plats->modifier($plat, $donnees, $allergenes));
    }

    public function retirerPlat(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $plat = $this->plats->verrouiller($id);

            if ($this->plats->utilise($plat)) {
                $this->plats->changerActif($plat, false);

                return false;
            }

            $this->plats->supprimer($plat);

            return true;
        });
    }

    public function ajouterPhoto(int $menuId, UploadedFile $fichier, string $texte): void
    {
        $chemin = $this->ranger($fichier);

        try {
            // Le menu verrouillé évite que deux ajouts simultanés prennent le même ordre.
            DB::transaction(fn () => $this->menus->ajouterPhoto($this->menus->verrouiller($menuId), $chemin, $texte));
        } catch (Throwable $erreur) {
            $this->effacerFichier($chemin);

            throw $erreur;
        }
    }

    // Le fichier est facultatif : on peut corriger seulement le texte.
    public function modifierPhoto(ImageMenu $photo, ?UploadedFile $fichier, string $texte): void
    {
        $ancien = $photo->chemin;
        $nouveau = $fichier ? $this->ranger($fichier) : $ancien;

        $this->menus->modifierPhoto($photo, $nouveau, $texte);

        if ($nouveau !== $ancien) {
            $this->effacerFichier($ancien);
        }
    }

    public function supprimerPhoto(ImageMenu $photo): void
    {
        $this->menus->supprimerPhoto($photo);
        $this->effacerFichier($photo->chemin);
    }

    public function avancerPhoto(ImageMenu $photo): void
    {
        DB::transaction(function () use ($photo) {
            $menu = $this->menus->verrouiller($photo->menu_id);
            $this->menus->avancerPhoto($menu, $photo->id);
        });
    }

    // store() invente un nom et choisit l'extension selon le contenu : le nom envoyé n'est jamais utilisé.
    private function ranger(UploadedFile $fichier): string
    {
        $chemin = $fichier->store(self::DOSSIER, 'public');

        if ($chemin === false) {
            throw ValidationException::withMessages(['photo' => 'La photo n\'a pas pu être enregistrée. Réessayez plus tard.']);
        }

        return self::ADRESSE_PUBLIQUE.$chemin;
    }

    private function effacerFichier(string $chemin): void
    {
        if (str_starts_with($chemin, self::ADRESSE_PUBLIQUE.self::DOSSIER.'/')) {
            Storage::disk('public')->delete(Str::after($chemin, self::ADRESSE_PUBLIQUE));
        }
    }
}
