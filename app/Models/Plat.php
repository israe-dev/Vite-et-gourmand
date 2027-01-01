<?php

namespace App\Models;

use App\Enums\TypePlat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Plat extends Model
{
    protected $table = 'plats';

    protected $casts = [
        'type' => TypePlat::class,
        'actif' => 'boolean',
    ];

    public function allergenes(): BelongsToMany
    {
        return $this->belongsToMany(Allergene::class, 'allergene_plat')->orderBy('libelle');
    }
}
