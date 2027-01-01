<?php

namespace App\Repositories\Contrats;

use App\Models\Commande;

interface StatistiqueRepositoryInterface
{
    // Crée le document de la commande, ou le remplace s'il existe déjà.
    public function enregistrer(Commande $commande): void;

    // Retire les documents dont la commande n'existe pas dans MySQL.
    public function garderSeulement(array $idsDesCommandes): void;
}
