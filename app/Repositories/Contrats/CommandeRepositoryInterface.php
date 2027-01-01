<?php

namespace App\Repositories\Contrats;

use App\Enums\ModeContact;
use App\Enums\StatutCommande;
use App\Models\Commande;
use App\Models\Menu;
use App\Models\Utilisateur;
use App\Support\Devis;
use DateTimeInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\LazyCollection;

interface CommandeRepositoryInterface
{
    public function trouver(int $id): Commande;

    // À appeler dans une transaction : personne d'autre ne peut changer la commande avant la fin.
    public function verrouiller(int $id): Commande;

    public function duClient(Utilisateur $client): Collection;

    // Filtres possibles : statut, client (nom ou e-mail).
    public function rechercher(array $filtres): LengthAwarePaginator;

    public function toutes(): LazyCollection;

    public function creer(Utilisateur $client, Menu $menu, array $livraison, Devis $devis): Commande;

    public function modifier(Commande $commande, array $livraison, Devis $devis): void;

    public function annuler(Commande $commande, Utilisateur $auteur, string $motif, ?ModeContact $contact = null): void;

    public function changerStatut(Commande $commande, StatutCommande $statut): void;

    public function creerPret(Commande $commande, string $description): void;

    public function fixerRetourAttendu(Commande $commande, DateTimeInterface $dateLimite): void;

    public function noterRetour(Commande $commande): void;

    public function ajouterHistorique(Commande $commande, StatutCommande $statut, Utilisateur $auteur): void;
}
