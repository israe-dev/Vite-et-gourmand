<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

// Le rôle n'est pas un champ : UtilisateurRepository::creerEmploye l'impose.
class EmployeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'ascii', 'email', 'max:191', 'unique:utilisateurs,email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }
}
