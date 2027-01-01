<?php

namespace App\Repositories;

use App\Enums\StatutCommande;
use App\Models\Commande;
use App\Repositories\Contrats\StatistiqueRepositoryInterface;
use DateTimeInterface;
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

    public function menus(): array
    {
        $menus = $this->agreger([
            ['$sort' => ['date_commande' => 1]],
            ['$group' => ['_id' => '$menu_id', 'titre' => ['$last' => '$menu_titre']]],
            ['$sort' => ['titre' => 1]],
        ]);

        return array_column($menus, 'titre', '_id');
    }

    public function parMenu(?int $menuId, ?DateTimeInterface $debut, ?DateTimeInterface $fin): array
    {
        $filtre = ['statut' => ['$ne' => StatutCommande::Annulee->value]];

        if ($menuId !== null) {
            $filtre['menu_id'] = $menuId;
        }
        if ($debut !== null) {
            $filtre['date_commande']['$gte'] = new UTCDateTime($debut);
        }
        if ($fin !== null) {
            $filtre['date_commande']['$lt'] = new UTCDateTime($fin);
        }

        $lignes = $this->agreger([
            ['$match' => $filtre],
            // $last garde ainsi le titre le plus récent d'un menu renommé.
            ['$sort' => ['date_commande' => 1]],
            ['$group' => [
                '_id' => '$menu_id',
                'titre' => ['$last' => '$menu_titre'],
                'nombre' => ['$sum' => 1],
                'ca' => ['$sum' => '$ca_menu'],
            ]],
            ['$sort' => ['ca' => -1, '_id' => 1]],
        ]);

        // Montants en centimes, comme dans le reste du site.
        return array_map(fn (array $ligne) => [
            'titre' => $ligne['titre'],
            'nombre' => $ligne['nombre'],
            'ca' => (int) round((float) (string) $ligne['ca'] * 100),
        ], $lignes);
    }

    private function agreger(array $etapes): array
    {
        return $this->collection()->aggregate($etapes, ['typeMap' => ['root' => 'array', 'document' => 'array']])->toArray();
    }

    private function collection(): Collection
    {
        return DB::connection('mongodb')->getCollection('commandes_stats');
    }
}
