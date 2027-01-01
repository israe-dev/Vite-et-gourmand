<?php

namespace App\Models;

use App\Enums\TypePlat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Plat extends Model
{
    protected $table = 'plats';

    // actif est absent : il change par son propre bouton.
    protected $fillable = ['nom', 'type', 'description'];

    protected $casts = [
        'type' => TypePlat::class,
        'actif' => 'boolean',
    ];

    public function menus(): BelongsToMany
    {
        return $this->belongsToMany(Menu::class, 'menu_plat');
    }

    public function allergenes(): BelongsToMany
    {
        return $this->belongsToMany(Allergene::class, 'allergene_plat')->orderBy('libelle');
    }
}
