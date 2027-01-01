<?php

namespace App\Http\Requests\Employe;

use App\Enums\StatutCommande;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Vérifie seulement que le statut existe. CommandeService vérifie que le changement est permis.
class StatutRequest extends FormRequest
{
    public function rules(): array
    {
        return ['nouveau_statut' => ['required', 'string', Rule::enum(StatutCommande::class)]];
    }
}
