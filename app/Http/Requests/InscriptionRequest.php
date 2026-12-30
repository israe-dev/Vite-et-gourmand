<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ReglesCoordonnees;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class InscriptionRequest extends FormRequest
{
    use ReglesCoordonnees;

    public function rules(): array
    {
        return [
            ...$this->reglesCoordonnees(obligatoires: true),
            'email' => ['required', 'string', 'ascii', 'email', 'max:191', 'unique:utilisateurs,email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }
}
