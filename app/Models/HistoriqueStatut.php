<?php

namespace App\Models;

use App\Enums\StatutCommande;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoriqueStatut extends Model
{
    protected $table = 'historique_statuts';

    // La table a une date de création, mais pas de date de modification.
    public const UPDATED_AT = null;

    protected $casts = ['statut' => StatutCommande::class];

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }
}
