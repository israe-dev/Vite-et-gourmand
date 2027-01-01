<?php

namespace App\Http\Requests\Employe;

use App\Enums\StatutCommande;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FiltresCommandeRequest extends FormRequest
{
    // Un filtre incorrect ramène à la liste complète, avec l'erreur sous le champ.
    protected $redirectRoute = 'employe.commandes';

    public function rules(): array
    {
        return [
            'statut' => ['nullable', 'string', Rule::enum(StatutCommande::class)],
            'client' => ['nullable', 'string', 'max:100'],
        ];
    }
}
