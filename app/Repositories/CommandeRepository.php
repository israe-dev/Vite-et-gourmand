<?php

namespace App\Repositories;

use App\Enums\StatutCommande;
use App\Models\Commande;
use App\Models\HistoriqueStatut;
use App\Models\Menu;
use App\Models\Utilisateur;
use App\Repositories\Contrats\CommandeRepositoryInterface;
use App\Support\Devis;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;

class CommandeRepository implements CommandeRepositoryInterface
{
    public function trouver(int $id): Commande
    {
        return Commande::with(['menu', 'utilisateur', 'historique', 'avis'])->findOrFail($id);
    }

    public function verrouiller(int $id): Commande
    {
        return Commande::lockForUpdate()->findOrFail($id);
    }

    public function duClient(Utilisateur $client): Collection
    {
        return Commande::with('menu')->whereBelongsTo($client)->latest()->latest('id')->get();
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

    public function annuler(Commande $commande, Utilisateur $auteur, string $motif): void
    {
        $commande->forceFill([
            'statut' => StatutCommande::Annulee,
            'motif_annulation' => $motif,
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
}
