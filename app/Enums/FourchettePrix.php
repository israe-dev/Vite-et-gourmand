<?php

namespace App\Enums;

enum FourchettePrix: string
{
    case MoinsDe25 = 'moins-de-25';
    case De25A35 = '25-a-35';
    case PlusDe35 = 'plus-de-35';

    public function libelle(): string
    {
        return match ($this) {
            self::MoinsDe25 => 'Moins de 25 €',
            self::De25A35 => 'De 25 € à 35 €',
            self::PlusDe35 => 'Plus de 35 €',
        };
    }

    // Bornes comprises, pour la requête SQL BETWEEN.
    public function bornes(): array
    {
        return match ($this) {
            self::MoinsDe25 => ['0.00', '24.99'],
            self::De25A35 => ['25.00', '35.00'],
            self::PlusDe35 => ['35.01', '999999.99'],
        };
    }
}
