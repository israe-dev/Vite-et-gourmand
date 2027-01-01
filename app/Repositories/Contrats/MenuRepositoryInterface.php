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
}
