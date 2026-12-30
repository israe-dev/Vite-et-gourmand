<?php

namespace App\Enums;

// Mêmes valeurs que la colonne roles.code.
enum RoleUtilisateur: string
{
    case Administrateur = 'administrateur';
    case Employe = 'employe';
    case Utilisateur = 'utilisateur';
}
