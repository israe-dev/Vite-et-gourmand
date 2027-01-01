<?php

namespace App\Policies;

use App\Enums\StatutCommande;
use App\Models\Commande;
use App\Models\Utilisateur;

class AvisPolicy
{
    // Un seul avis, par le client de la commande, une fois celle-ci terminée.
    public function create(Utilisateur $utilisateur, Commande $commande): bool
    {
        return $commande->utilisateur_id === $utilisateur->id
            && $commande->statut === StatutCommande::Terminee
            && $commande->avis === null;
    }
}
