<?php

namespace App\Http\Requests;

use App\Enums\FourchettePrix;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FiltresMenuRequest extends FormRequest
{
    // Un filtre incorrect ramène à la liste complète, avec l'erreur sous le champ.
    protected $redirectRoute = 'menus';

    public function rules(): array
    {
        return [
            'prix_max' => ['nullable', 'numeric', 'min:1', 'max:1000'],
            'fourchette' => ['nullable', 'string', Rule::enum(FourchettePrix::class)],
            'theme' => ['nullable', 'integer', 'exists:themes,id'],
            'regime' => ['nullable', 'integer', 'exists:regimes,id'],
            'personnes' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }
}
