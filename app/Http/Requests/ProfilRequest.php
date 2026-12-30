<?php

namespace App\Http\Requests;

use App\Enums\RoleUtilisateur;
use App\Http\Requests\Concerns\ReglesCoordonnees;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfilRequest extends FormRequest
{
    use ReglesCoordonnees;

    public function rules(): array
    {
        $utilisateur = $this->user();
        $changeEmail = $this->input('email') !== $utilisateur->email;

        return [
            // Un employé peut ne pas avoir d'adresse, un client en a besoin pour commander.
            ...$this->reglesCoordonnees(obligatoires: $utilisateur->aRole(RoleUtilisateur::Utilisateur)),
            'email' => ['required', 'string', 'ascii', 'email', 'max:191', Rule::unique('utilisateurs', 'email')->ignore($utilisateur->id)],
            // Sans ce contrôle, un ordinateur laissé ouvert suffirait pour voler le compte.
            'mot_de_passe_actuel' => $changeEmail ? ['required', 'string', 'current_password'] : ['exclude'],
        ];
    }
}
