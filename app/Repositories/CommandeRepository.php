<?php

namespace App\Repositories;

use App\Enums\ModeContact;
use App\Enums\StatutCommande;
use App\Models\Commande;
use App\Models\HistoriqueStatut;
use App\Models\Menu;
use App\Models\PretMateriel;
use App\Models\Utilisateur;
use App\Repositories\Contrats\CommandeRepositoryInterface;
use App\Support\Devis;
use DateTimeInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;

class CommandeRepository implements CommandeRepositoryInterface
{
    private const PAR_PAGE = 20;

    public function trouver(int $id): Commande
    {
        return Commande::with(['menu', 'utilisateur', 'historique.auteur', 'avis', 'pret'])->findOrFail($id);
    }

    public function verrouiller(int $id): Commande
    {
        return Commande::with('pret')->lockForUpdate()->findOrFail($id);
    }

    public function duClient(Utilisateur $client): Collection
    {
        return Commande::with('menu')->whereBelongsTo($client)->latest()->latest('id')->get();
    }

    public function rechercher(array $filtres): LengthAwarePaginator
    {
        return Commande::with(['menu', 'utilisateur'])
            ->when($filtres['statut'] ?? null, fn (Builder $q, $statut) => $q->where('statut', $statut))
            ->when($filtres['client'] ?? null, fn (Builder $q, $texte) => $q->whereHas('utilisateur', fn (Builder $client) => $this->nomOuEmail($client, $texte)))
            ->latest()->latest('id')
            ->paginate(self::PAR_PAGE)
            ->withQueryString();
    }

    // Par paquets : la mémoire utilisée ne dépend pas du nombre de commandes.
    public function toutes(): LazyCollection
    {
        return Commande::with('menu')->lazyById(200);
    }

    public function creer(Utilisateur $client, Menu $menu, array $livraison, Devis $devis): Commande
    {
        $commande = new Commande($livraison);
        $commande->utilisateur()->associate($client);
        $commande->menu()->associate($menu);
        $commande->forceFill([
            ...$devis->colonnes(),
            'statut' => StatutCommande::EnAttente,
            // Référence provisoire : la vraie contient le numéro donné par la base.
            'reference' => Str::random(20),
        ])->save();

        $commande->forceFill([
            'reference' => sprintf('VG-%s-%04d', $commande->created_at->format('Y'), $commande->id),
        ])->save();

        return $commande;
    }

    public function modifier(Commande $commande, array $livraison, Devis $devis): void
    {
        $commande->fill($livraison)->forceFill($devis->colonnes())->save();
    }

    public function annuler(Commande $commande, Utilisateur $auteur, string $motif, ?ModeContact $contact = null): void
    {
        $commande->forceFill([
            'statut' => StatutCommande::Annulee,
            'motif_annulation' => $motif,
            'mode_contact_annulation' => $contact,
            'annulee_par' => $auteur->id,
        ])->save();
    }

    public function ajouterHistorique(Commande $commande, StatutCommande $statut, Utilisateur $auteur): void
    {
        $ligne = new HistoriqueStatut;
        $ligne->forceFill([
            'commande_id' => $commande->id,
            'utilisateur_id' => $auteur->id,
            'statut' => $statut,
        ])->save();
    }

    public function changerStatut(Commande $commande, StatutCommande $statut): void
    {
        $commande->forceFill(['statut' => $statut])->save();
    }

    // Le montant de 600 € est donné par la base.
    public function creerPret(Commande $commande, string $description): void
    {
        $pret = new PretMateriel;
        $pret->forceFill([
            'commande_id' => $commande->id,
            'description' => $description,
            'date_pret' => today(),
        ])->save();
    }

    public function fixerRetourAttendu(Commande $commande, DateTimeInterface $dateLimite): void
    {
        $commande->pret->forceFill(['date_limite_retour' => $dateLimite])->save();
    }

    public function noterRetour(Commande $commande): void
    {
        $commande->pret->forceFill(['date_retour' => today()])->save();
    }

    // « Camille Durand » et « Durand Camille » donnent le même résultat.
    private function nomOuEmail(Builder $client, string $texte): void
    {
        // % et _ ont un sens spécial dans LIKE : la barre oblique les remet en texte simple.
        $motif = '%'.addcslashes($texte, '%_\\').'%';

        $client->where(fn (Builder $q) => $q
            ->whereRaw("CONCAT_WS(' ', prenom, nom, prenom) LIKE ?", [$motif])
            ->orWhere('email', 'like', $motif));
    }
}
