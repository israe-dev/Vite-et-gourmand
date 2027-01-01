<?php

namespace App\Policies;

use App\Models\Commande;
use App\Models\Utilisateur;

class CommandePolicy
{
    public function view(Utilisateur $utilisateur, Commande $commande): bool
    {
        return $commande->utilisateur_id === $utilisateur->id;
    }

    // Sert aussi pour l'annulation par le client : les deux suivent la même règle.
    public function update(Utilisateur $utilisateur, Commande $commande): bool
    {
        return $this->view($utilisateur, $commande) && $commande->modifiable();
    }
}
