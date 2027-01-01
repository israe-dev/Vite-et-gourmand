<?php

namespace App\Enums;

// Mêmes valeurs que la colonne commandes.mode_contact_annulation.
enum ModeContact: string
{
    case Gsm = 'gsm';
    case Email = 'email';

    public function libelle(): string
    {
        return match ($this) {
            self::Gsm => 'Appel GSM',
            self::Email => 'E-mail',
        };
    }
}
