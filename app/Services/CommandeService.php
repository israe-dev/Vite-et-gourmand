<?php

namespace App\Services;

use App\Enums\ModeContact;
use App\Enums\StatutCommande;
use App\Exceptions\CommandeImpossible;
use App\Mail\CommandeTerminee;
use App\Mail\ConfirmationCommande;
use App\Mail\RetourMateriel;
use App\Models\Commande;
use App\Models\Menu;
use App\Models\Utilisateur;
use App\Repositories\Contrats\CommandeRepositoryInterface;
use App\Repositories\Contrats\MenuRepositoryInterface;
use App\Support\Devis;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class CommandeService
{
    private const JOURS_POUR_RENDRE_LE_MATERIEL = 10;

    private const ADRESSE = ['adresse_livraison', 'code_postal_livraison', 'ville_livraison'];

    public function __construct(
        private CommandeRepositoryInterface $commandes,
        private MenuRepositoryInterface $menus,
        private TarificationService $tarification,
        private DistanceService $distances,
        private StatistiqueService $statistiques,
        private JoursOuvresService $joursOuvres,
    ) {}

    public function devis(Menu $menu, array $livraison): Devis
    {
        return $this->tarifer($menu, $livraison, $this->distance($livraison));
    }

    // Garde le prix par personne du jour de la commande, et la distance si l'adresse est la même.
    public function devisModification(Commande $commande, array $livraison): Devis
    {
        $distance = $this->memeAdresse($commande, $livraison)
            ? (float) $commande->distance_km
            : $this->distance($livraison);

        return $this->tarification->calculer(
            $commande->prix_unitaire,
            (int) $livraison['nombre_personnes'],
            $commande->menu->nb_personnes_minimum,
            $distance,
        );
    }

    // $cle est créée avec le récapitulatif : deux envois du même récapitulatif donnent une seule commande.
    public function creer(Utilisateur $client, int $menuId, array $livraison, string $cle): Commande
    {
        $cle = "commande:{$client->id}:{$cle}";

        try {
            // Le second clic attend ici la fin du premier, puis retrouve sa commande.
            return Cache::lock("{$cle}:verrou", 30)->block(20, function () use ($client, $menuId, $livraison, $cle) {
                if ($dejaCreee = Cache::get($cle)) {
                    return $this->commandes->trouver($dejaCreee);
                }

                $commande = $this->enregistrer($client, $menuId, $livraison);
                Cache::put($cle, $commande->id, now()->addDay());
                $this->statistiques->copier($commande);
                $this->envoyer($commande, new ConfirmationCommande($commande), 'E-mail de confirmation non envoyé');

                return $commande;
            });
        } catch (LockTimeoutException) {
            throw new CommandeImpossible('Votre commande est déjà en cours d\'enregistrement. Vérifiez la page « Mes commandes ».');
        }
    }

    public function modifier(Commande $commande, array $livraison): void
    {
        $devis = $this->devisModification($commande, $livraison);

        DB::transaction(function () use ($commande, $livraison, $devis) {
            $verrouillee = $this->verrouillerModifiable($commande);
            $this->commandes->modifier($verrouillee, $livraison, $devis);
        });

        $this->statistiques->copier($this->commandes->trouver($commande->id));
    }

    public function annulerParClient(Commande $commande, Utilisateur $client): void
    {
        DB::transaction(function () use ($commande, $client) {
            $verrouillee = $this->verrouillerModifiable($commande);
            $this->commandes->annuler($verrouillee, $client, 'Annulée par le client avant acceptation.');
            $this->commandes->ajouterHistorique($verrouillee, StatutCommande::Annulee, $client);
            $this->menus->ajouterAuStock($verrouillee->menu_id, 1);
        });

        $this->statistiques->copier($this->commandes->trouver($commande->id));
    }

    // $nouveau vient du navigateur : il est accepté seulement s'il suit le statut actuel de la base.
    public function changerStatut(Commande $commande, StatutCommande $nouveau, Utilisateur $auteur): void
    {
        DB::transaction(function () use ($commande, $nouveau, $auteur) {
            $verrouillee = $this->commandes->verrouiller($commande->id);

            if ($verrouillee->statutSuivant() !== $nouveau) {
                throw new CommandeImpossible("Changement refusé : la commande est au statut « {$verrouillee->statut->libelle()} ».");
            }

            $this->commandes->changerStatut($verrouillee, $nouveau);
            $this->commandes->ajouterHistorique($verrouillee, $nouveau, $auteur);
            $this->mettreAJourLePret($verrouillee, $nouveau);
        });

        $aJour = $this->commandes->trouver($commande->id);
        $this->statistiques->copier($aJour);
        $this->prevenirLeClient($aJour);
    }

    // Le client a déjà été contacté : le motif et le moyen de contact sont gardés avec la commande.
    public function annulerParEquipe(Commande $commande, Utilisateur $auteur, string $motif, ModeContact $contact): void
    {
        DB::transaction(function () use ($commande, $auteur, $motif, $contact) {
            $verrouillee = $this->commandes->verrouiller($commande->id);

            if (! $verrouillee->statut->annulable()) {
                throw new CommandeImpossible("Annulation refusée : la commande est au statut « {$verrouillee->statut->libelle()} ».");
            }

            $this->commandes->annuler($verrouillee, $auteur, $motif, $contact);
            $this->commandes->ajouterHistorique($verrouillee, StatutCommande::Annulee, $auteur);
            $this->menus->ajouterAuStock($verrouillee->menu_id, 1);
        });

        $this->statistiques->copier($this->commandes->trouver($commande->id));
    }

    public function enregistrerPret(Commande $commande, string $description): void
    {
        DB::transaction(function () use ($commande, $description) {
            $verrouillee = $this->commandes->verrouiller($commande->id);

            if (! $verrouillee->peutRecevoirUnPret()) {
                throw new CommandeImpossible('Prêt refusé : la commande a déjà un prêt, ou elle est terminée ou annulée.');
            }

            $this->commandes->creerPret($verrouillee, $description);
        });
    }

    private function mettreAJourLePret(Commande $commande, StatutCommande $nouveau): void
    {
        if ($commande->pret === null) {
            return;
        }

        if ($nouveau === StatutCommande::AttenteRetourMateriel) {
            $this->commandes->fixerRetourAttendu($commande, $this->joursOuvres->ajouter(today(), self::JOURS_POUR_RENDRE_LE_MATERIEL));
        }

        if ($nouveau === StatutCommande::Terminee) {
            $this->commandes->noterRetour($commande);
        }
    }

    private function prevenirLeClient(Commande $commande): void
    {
        match ($commande->statut) {
            StatutCommande::AttenteRetourMateriel => $this->envoyer($commande, new RetourMateriel($commande), 'E-mail de retour du matériel non envoyé'),
            StatutCommande::Terminee => $this->envoyer($commande, new CommandeTerminee($commande), 'E-mail de commande terminée non envoyé'),
            default => null,
        };
    }

    private function enregistrer(Utilisateur $client, int $menuId, array $livraison): Commande
    {
        // Avant la transaction : un appel lent à l'IGN ne doit pas bloquer le menu pour les autres clients.
        $distance = $this->distance($livraison);

        $id = DB::transaction(function () use ($client, $menuId, $livraison, $distance) {
            $menu = $this->menus->verrouiller($menuId);

            if (! $menu->actif || ! $menu->disponible()) {
                throw new CommandeImpossible('Ce menu n\'est plus disponible à la commande.');
            }

            $commande = $this->commandes->creer($client, $menu, $livraison, $this->tarifer($menu, $livraison, $distance));
            $this->commandes->ajouterHistorique($commande, StatutCommande::EnAttente, $client);
            // Une commande = une unité, quel que soit le nombre de personnes.
            $this->menus->ajouterAuStock($menu->id, -1);

            return $commande->id;
        });

        // Relue en base pour obtenir la colonne « total », calculée par MySQL.
        return $this->commandes->trouver($id);
    }

    // Le statut est relu sous verrou : un employé a pu accepter la commande entre-temps.
    private function verrouillerModifiable(Commande $commande): Commande
    {
        $verrouillee = $this->commandes->verrouiller($commande->id);

        if (! $verrouillee->modifiable()) {
            throw new CommandeImpossible('Cette commande ne peut plus être modifiée ni annulée en ligne. Contactez-nous.');
        }

        return $verrouillee;
    }

    // La commande est déjà enregistrée : une panne d'e-mail est notée, sans donnée personnelle.
    private function envoyer(Commande $commande, Mailable $message, string $siEchec): void
    {
        try {
            Mail::to($commande->utilisateur->email)->send($message);
        } catch (Throwable $erreur) {
            Log::error($siEchec, ['commande' => $commande->id, 'erreur' => $erreur::class]);
        }
    }

    private function tarifer(Menu $menu, array $livraison, float $distance): Devis
    {
        return $this->tarification->calculer(
            $menu->prix_par_personne,
            (int) $livraison['nombre_personnes'],
            $menu->nb_personnes_minimum,
            $distance,
        );
    }

    private function distance(array $livraison): float
    {
        return $this->distances->depuisAtelier(
            $livraison['adresse_livraison'],
            $livraison['code_postal_livraison'],
            $livraison['ville_livraison'],
        );
    }

    private function memeAdresse(Commande $commande, array $livraison): bool
    {
        foreach (self::ADRESSE as $champ) {
            if (Str::lower(trim($commande->$champ)) !== Str::lower(trim($livraison[$champ]))) {
                return false;
            }
        }

        return true;
    }
}
