<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Menu extends Model
{
    protected $table = 'menus';

    // actif est absent : il change par son propre bouton.
    protected $fillable = [
        'theme_id',
        'regime_id',
        'titre',
        'description',
        'conditions',
        'nb_personnes_minimum',
        'prix_par_personne',
        'delai_commande_jours',
        'stock_commandes',
    ];

    protected $casts = ['actif' => 'boolean'];

    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
    }

    public function regime(): BelongsTo
    {
        return $this->belongsTo(Regime::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ImageMenu::class)->orderBy('ordre');
    }

    public function plats(): BelongsToMany
    {
        return $this->belongsToMany(Plat::class, 'menu_plat');
    }

    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class);
    }

    public function disponible(): bool
    {
        return $this->stock_commandes > 0;
    }

    // Aujourd'hui + le délai du menu.
    public function premiereDatePossible(): Carbon
    {
        return today()->addDays((int) $this->delai_commande_jours);
    }
}
