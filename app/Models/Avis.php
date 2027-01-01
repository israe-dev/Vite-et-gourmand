<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Avis extends Model
{
    protected $table = 'avis';

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class);
    }

    // Le prénom seul : le nom de famille n'est jamais publié.
    public function auteur(): string
    {
        return $this->commande->utilisateur->prenom ?? 'Client';
    }
}
