<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Horaire extends Model
{
    private const JOURS = [1 => 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

    protected $table = 'horaires';

    public $timestamps = false;

    public function nomDuJour(): string
    {
        return self::JOURS[$this->jour];
    }

    public function plage(): string
    {
        if ($this->heure_ouverture === null) {
            return 'Fermé';
        }

        return $this->heure($this->heure_ouverture).' à '.$this->heure($this->heure_fermeture);
    }

    // La base renvoie 09:00:00, on affiche 09 h 00.
    private function heure(string $heure): string
    {
        return substr($heure, 0, 2).' h '.substr($heure, 3, 2);
    }
}
