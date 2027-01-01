<?php

namespace App\Repositories;

use App\Models\Avis;
use Illuminate\Database\Eloquent\Collection;

class AvisRepository
{
    public function derniersValides(int $nombre): Collection
    {
        return Avis::with('commande.utilisateur')
            ->where('statut', 'valide')
            ->latest()
            ->limit($nombre)
            ->get();
    }
}
