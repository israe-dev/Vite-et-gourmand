<?php

namespace App\Http\Requests\Employe;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

// Création et modification d'un menu.
class MenuRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'titre' => ['required', 'string', 'max:120', Rule::unique('menus', 'titre')->ignore($this->route('id'))],
            'description' => ['required', 'string', 'max:2000'],
            'conditions' => ['required', 'string', 'max:2000'],
            'theme_id' => ['required', 'integer', 'exists:themes,id'],
            'regime_id' => ['required', 'integer', 'exists:regimes,id'],
            'nb_personnes_minimum' => ['required', 'integer', 'between:1,1000'],
            'prix_par_personne' => ['required', 'decimal:0,2', 'between:0.01,9999.99'],
            'delai_commande_jours' => ['required', 'integer', 'between:0,365'],
            'stock_commandes' => ['required', 'integer', 'between:0,10000'],
            'plats' => ['required', 'array'],
            'plats.*' => ['integer', 'distinct', 'exists:plats,id'],
            'stock_affiche' => [Rule::requiredIf($this->isMethod('PUT')), 'integer'],
        ];
    }

    public function messages(): array
    {
        return ['plats.required' => 'Choisissez au moins un plat.'];
    }

    public function donnees(): array
    {
        return Arr::except($this->validated(), ['plats', 'stock_affiche']);
    }
}
