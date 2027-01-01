<?php

namespace App\Models;

use App\Enums\StatutCommande;
use Illuminate\Database\Eloquent\Model;

class HistoriqueStatut extends Model
{
    protected $table = 'historique_statuts';

    // La table a une date de création, mais pas de date de modification.
    public const UPDATED_AT = null;

    protected $casts = ['statut' => StatutCommande::class];
}
