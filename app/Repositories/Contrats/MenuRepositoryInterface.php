<?php

namespace App\Repositories\Contrats;

use App\Models\Menu;
use Illuminate\Database\Eloquent\Collection;

interface MenuRepositoryInterface
{
    // Filtres possibles : prix_max, fourchette, theme, regime, personnes.
    public function rechercher(array $filtres): Collection;

    public function pourAccueil(int $nombre): Collection;

    public function trouverActif(int $id): Menu;

    public function themes(): Collection;

    public function regimes(): Collection;

    // À appeler dans une transaction : deux clients ne peuvent pas prendre la dernière place.
    public function verrouiller(int $id): Menu;

    // Une quantité négative retire du stock.
    public function ajouterAuStock(int $id, int $quantite): void;
}
