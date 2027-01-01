<?php

namespace App\Support;

class Affichage
{
    // \u{A0} : espace insécable, le symbole € ne passe jamais seul à la ligne.
    public static function euros(string|float $montant): string
    {
        return number_format((float) $montant, 2, ',', "\u{A0}")."\u{A0}€";
    }
}
