<?php

namespace App\Repositories;

use App\Models\Commande;
use App\Repositories\Contrats\StatistiqueRepositoryInterface;
use Illuminate\Support\Facades\DB;
use MongoDB\BSON\Decimal128;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;

class StatistiqueRepository implements StatistiqueRepositoryInterface
{
    // Aucune donnée personnelle : ni nom, ni e-mail, ni adresse.
    public function enregistrer(Commande $commande): void
    {
        $this->collection()->replaceOne(
            ['commande_id' => $commande->id],
            [
                'commande_id' => $commande->id,
                'reference' => $commande->reference,
                'menu_id' => $commande->menu_id,
                'menu_titre' => $commande->menu->titre,
                'date_commande' => new UTCDateTime($commande->created_at),
                'nombre_personnes' => $commande->nombre_personnes,
                'ca_menu' => new Decimal128($commande->prix_menu),
                'statut' => $commande->statut->value,
            ],
            ['upsert' => true],
        );
    }

    public function garderSeulement(array $idsDesCommandes): void
    {
        $this->collection()->deleteMany(['commande_id' => ['$nin' => $idsDesCommandes]]);
    }

    private function collection(): Collection
    {
        return DB::connection('mongodb')->getCollection('commandes_stats');
    }
}
