<?php

namespace App\Repositories;

use App\Enums\RoleUtilisateur;
use App\Models\Role;
use App\Models\Utilisateur;
use App\Repositories\Contrats\UtilisateurRepositoryInterface;

class UtilisateurRepository implements UtilisateurRepositoryInterface
{
    public function creerClient(array $donnees): Utilisateur
    {
        $utilisateur = new Utilisateur($donnees);
        $utilisateur->role()->associate(Role::where('code', RoleUtilisateur::Utilisateur)->firstOrFail());
        $utilisateur->actif = true;
        $utilisateur->save();

        return $utilisateur;
    }

    public function modifierProfil(Utilisateur $utilisateur, array $donnees): void
    {
        $utilisateur->update($donnees);
    }

    public function changerMotDePasse(Utilisateur $utilisateur, string $motDePasse): void
    {
        $utilisateur->update(['password' => $motDePasse]);
    }
}
