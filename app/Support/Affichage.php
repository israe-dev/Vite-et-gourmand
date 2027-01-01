<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

class Affichage
{
    // \u{A0} : espace insécable, le symbole € ne passe jamais seul à la ligne.
    public static function euros(string|float $montant): string
    {
        return number_format((float) $montant, 2, ',', "\u{A0}")."\u{A0}€";
    }

    public static function centimes(int $montant): string
    {
        return self::euros($montant / 100);
    }

    public static function date(DateTimeInterface $date): string
    {
        // En français, le premier du mois s'écrit « 1er ».
        return Carbon::instance($date)->translatedFormat($date->format('j') === '1' ? 'j\\e\\r F Y' : 'j F Y');
    }

    // « 19:30 » ou « 19:30:00 » devient « 19 h 30 ».
    public static function heure(string $heure): string
    {
        return str_replace(':', "\u{A0}h\u{A0}", substr($heure, 0, 5));
    }

    public static function dateHeure(DateTimeInterface $date): string
    {
        return self::date($date).' à '.self::heure($date->format('H:i'));
    }
}
