<?php

namespace App\Repositories\Contrats;

use App\Models\Utilisateur;

interface UtilisateurRepositoryInterface
{
    public function creerClient(array $donnees): Utilisateur;

    public function modifierProfil(Utilisateur $utilisateur, array $donnees): void;

    public function changerMotDePasse(Utilisateur $utilisateur, string $motDePasse): void;
}
