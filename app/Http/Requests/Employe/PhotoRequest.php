<?php

namespace App\Http\Requests\Employe;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PhotoRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'photo' => [
                // À la modification, sans nouveau fichier, seul le texte change.
                Rule::requiredIf($this->isMethod('POST')),
                'nullable',
                'file',
                // mimes lit le contenu du fichier, pas son nom ni ce qu'annonce le navigateur.
                'mimes:jpeg,png,webp',
                'max:2048',
                // dimensions oblige PHP à lire l'image : un début d'image ne suffit pas.
                'dimensions:max_width=8000,max_height=8000',
            ],
            'texte_alternatif' => ['required', 'string', 'max:255'],
        ];
    }
}
