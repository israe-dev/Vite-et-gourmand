<?php

namespace App\Repositories;

use App\Enums\RoleUtilisateur;
use App\Models\Role;
use App\Models\Utilisateur;
use App\Repositories\Contrats\UtilisateurRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class UtilisateurRepository implements UtilisateurRepositoryInterface
{
    public function creerClient(array $donnees): Utilisateur
    {
        return $this->creer($donnees, RoleUtilisateur::Utilisateur);
    }

    public function modifierProfil(Utilisateur $utilisateur, array $donnees): void
    {
        $utilisateur->update($donnees);
    }

    public function changerMotDePasse(Utilisateur $utilisateur, string $motDePasse): void
    {
        $utilisateur->update(['password' => $motDePasse]);
    }

    public function employes(): Collection
    {
        return $this->comptesEmployes()->orderByDesc('actif')->orderBy('email')->get();
    }

    public function creerEmploye(string $email, string $motDePasse): Utilisateur
    {
        return $this->creer(['email' => $email, 'password' => $motDePasse], RoleUtilisateur::Employe);
    }

    public function trouverEmploye(int $id): Utilisateur
    {
        return $this->comptesEmployes()->findOrFail($id);
    }

    public function changerActif(Utilisateur $utilisateur, bool $actif): void
    {
        $utilisateur->forceFill(['actif' => $actif])->save();
    }

    // Le rôle est toujours choisi ici, jamais par le navigateur.
    private function creer(array $donnees, RoleUtilisateur $role): Utilisateur
    {
        $utilisateur = new Utilisateur($donnees);
        $utilisateur->role()->associate(Role::where('code', $role)->firstOrFail());
        $utilisateur->actif = true;
        $utilisateur->save();

        return $utilisateur;
    }

    private function comptesEmployes(): Builder
    {
        return Utilisateur::whereRelation('role', 'code', RoleUtilisateur::Employe);
    }
}
