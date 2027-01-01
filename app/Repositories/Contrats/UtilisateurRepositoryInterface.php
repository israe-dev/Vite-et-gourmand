<?php

namespace App\Repositories\Contrats;

use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Collection;

interface UtilisateurRepositoryInterface
{
    public function creerClient(array $donnees): Utilisateur;

    public function modifierProfil(Utilisateur $utilisateur, array $donnees): void;

    public function changerMotDePasse(Utilisateur $utilisateur, string $motDePasse): void;

    public function employes(): Collection;

    public function creerEmploye(string $email, string $motDePasse): Utilisateur;

    // Échoue si le compte existe mais n'est pas un compte employé.
    public function trouverEmploye(int $id): Utilisateur;

    public function changerActif(Utilisateur $utilisateur, bool $actif): void;
}
