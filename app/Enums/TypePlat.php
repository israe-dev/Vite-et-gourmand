<?php

namespace App\Enums;

// L'ordre des cas est l'ordre d'affichage sur la fiche d'un menu.
enum TypePlat: string
{
    case Entree = 'entree';
    case Plat = 'plat';
    case Dessert = 'dessert';

    public function titre(): string
    {
        return match ($this) {
            self::Entree => 'Entrées',
            self::Plat => 'Plats',
            self::Dessert => 'Desserts',
        };
    }
}
