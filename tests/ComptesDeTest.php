<?php

namespace Tests;

use App\Models\Utilisateur;

// Comptes fictifs chargés par 02_donnees.sql.
trait ComptesDeTest
{
    protected function administrateur(): Utilisateur
    {
        return Utilisateur::findOrFail(1);
    }

    protected function employe(): Utilisateur
    {
        return Utilisateur::findOrFail(2);
    }

    protected function client(): Utilisateur
    {
        return Utilisateur::findOrFail(4);
    }
}
