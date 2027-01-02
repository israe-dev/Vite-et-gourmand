<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ReglesCoordonnees;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

class ContactRequest extends FormRequest
{
    use ReglesCoordonnees;

    public function rules(): array
    {
        return [
            // Mêmes règles que l'inscription, mais facultatives. L'adresse n'est pas demandée.
            ...Arr::only($this->reglesCoordonnees(obligatoires: false), ['nom', 'prenom', 'telephone']),
            'titre' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'email' => ['required', 'string', 'ascii', 'email', 'max:191'],
        ];
    }

    // L'erreur reprend le mot de l'étiquette « Votre message ».
    public function attributes(): array
    {
        return ['description' => 'message'];
    }
}
