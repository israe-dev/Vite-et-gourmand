<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PretMateriel extends Model
{
    protected $table = 'prets_materiel';

    public $timestamps = false;

    protected $casts = [
        'date_pret' => 'date',
        'date_limite_retour' => 'date',
        'date_retour' => 'date',
    ];
}
