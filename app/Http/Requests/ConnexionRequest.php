<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class ConnexionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'ascii', 'email', 'max:191'],
            'password' => ['required', 'string'],
        ];
    }

    // Clé hachée : l'adresse e-mail n'est pas écrite en clair dans la table cache.
    public function cleDesEssais(): string
    {
        return 'connexion:'.hash('sha256', Str::lower($this->validated('email')).'|'.$this->ip());
    }
}
