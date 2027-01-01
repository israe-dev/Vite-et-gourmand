<?php

namespace App\Repositories;

use App\Enums\FourchettePrix;
use App\Models\ImageMenu;
use App\Models\Menu;
use App\Models\Regime;
use App\Models\Theme;
use App\Repositories\Contrats\MenuRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class MenuRepository implements MenuRepositoryInterface
{
    // when() ajoute la condition seulement si le filtre est rempli.
    public function rechercher(array $filtres): Collection
    {
        return $this->actifs()
            ->when($filtres['prix_max'] ?? null, fn (Builder $q, $prix) => $q->where('prix_par_personne', '<=', $prix))
            ->when($filtres['fourchette'] ?? null, fn (Builder $q, $code) => $q->whereBetween('prix_par_personne', FourchettePrix::from($code)->bornes()))
            ->when($filtres['theme'] ?? null, fn (Builder $q, $id) => $q->where('theme_id', $id))
            ->when($filtres['regime'] ?? null, fn (Builder $q, $id) => $q->where('regime_id', $id))
            // Un groupe de 5 peut choisir tous les menus dont le minimum est 5 ou moins.
            ->when($filtres['personnes'] ?? null, fn (Builder $q, $nombre) => $q->where('nb_personnes_minimum', '<=', $nombre))
            ->orderBy('prix_par_personne')
            ->get();
    }

    public function pourAccueil(int $nombre): Collection
    {
        return $this->actifs()->where('stock_commandes', '>', 0)->orderBy('prix_par_personne')->limit($nombre)->get();
    }

    // findOrFail affiche la page 404 si le menu n'existe pas ou s'il est désactivé.
    public function trouverActif(int $id): Menu
    {
        return $this->actifs()
            ->with(['plats' => fn ($q) => $q->where('actif', true)->orderBy('nom'), 'plats.allergenes'])
            ->findOrFail($id);
    }

    public function tous(): Collection
    {
        return Menu::with(['theme', 'regime', 'images'])->withCount('commandes')->orderByDesc('actif')->orderBy('titre')->get();
    }

    public function trouver(int $id): Menu
    {
        return Menu::with(['plats', 'images'])->findOrFail($id);
    }

    public function themes(): Collection
    {
        return Theme::orderBy('libelle')->get();
    }

    public function regimes(): Collection
    {
        return Regime::orderBy('libelle')->get();
    }

    public function verrouiller(int $id): Menu
    {
        return Menu::lockForUpdate()->findOrFail($id);
    }

    public function ajouterAuStock(int $id, int $quantite): void
    {
        Menu::whereKey($id)->increment('stock_commandes', $quantite);
    }

    public function creer(array $donnees, array $plats): Menu
    {
        $menu = Menu::create($donnees);
        $menu->plats()->sync($plats);

        return $menu;
    }

    public function modifier(Menu $menu, array $donnees, array $plats): void
    {
        $menu->update($donnees);
        $menu->plats()->sync($plats);
    }

    public function dejaCommande(Menu $menu): bool
    {
        return $menu->commandes()->exists();
    }

    public function changerActif(Menu $menu, bool $actif): void
    {
        $menu->forceFill(['actif' => $actif])->save();
    }

    // La base retire aussi les lignes liées dans menu_plat et images_menu.
    public function supprimer(Menu $menu): void
    {
        $menu->delete();
    }

    public function photos(Menu $menu): Collection
    {
        return $menu->images()->get();
    }

    public function trouverPhoto(int $menuId, int $photoId): ImageMenu
    {
        return ImageMenu::where('menu_id', $menuId)->findOrFail($photoId);
    }

    public function ajouterPhoto(Menu $menu, string $chemin, string $texte): void
    {
        $photo = new ImageMenu;
        $photo->forceFill([
            'menu_id' => $menu->id,
            'chemin' => $chemin,
            'texte_alternatif' => $texte,
            'ordre' => $menu->images()->max('ordre') + 1,
        ])->save();
    }

    public function modifierPhoto(ImageMenu $photo, string $chemin, string $texte): void
    {
        $photo->forceFill(['chemin' => $chemin, 'texte_alternatif' => $texte])->save();
    }

    public function supprimerPhoto(ImageMenu $photo): void
    {
        $photo->delete();
    }

    public function avancerPhoto(Menu $menu, int $photoId): void
    {
        $photo = $this->trouverPhoto($menu->id, $photoId);
        $precedente = $menu->images()->where('ordre', '<', $photo->ordre)->reorder('ordre', 'desc')->first();

        if ($precedente === null) {
            return;
        }

        [$avant, $apres] = [$precedente->ordre, $photo->ordre];

        // La base refuse deux photos au même ordre : la place 0 sert pendant l'échange.
        $precedente->forceFill(['ordre' => 0])->save();
        $photo->forceFill(['ordre' => $avant])->save();
        $precedente->forceFill(['ordre' => $apres])->save();
    }

    // Tout le site public passe par ici : un menu désactivé n'apparaît nulle part.
    private function actifs(): Builder
    {
        return Menu::with(['theme', 'regime', 'images'])->where('actif', true);
    }
}
