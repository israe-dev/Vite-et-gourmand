<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class NouveauMotDePasseRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'ascii', 'email', 'max:191'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }
}
