<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StatistiquesRequest extends FormRequest
{
    // Un filtre incorrect ramène à la page complète, avec l'erreur sous le champ.
    protected $redirectRoute = 'admin.statistiques';

    public function rules(): array
    {
        return [
            // Pas de contrôle dans MySQL : un menu inconnu donne simplement un tableau vide.
            'menu' => ['nullable', 'integer', 'min:1'],
            'debut' => ['nullable', 'date_format:Y-m-d'],
            'fin' => ['nullable', 'date_format:Y-m-d', ...($this->filled('debut') ? ['after_or_equal:debut'] : [])],
        ];
    }

    public function messages(): array
    {
        return ['fin.after_or_equal' => 'La date de fin doit être le même jour que la date de début, ou après.'];
    }
}
