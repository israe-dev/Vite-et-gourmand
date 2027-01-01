<?php

namespace App\Http\Requests\Employe;

use App\Enums\TypePlat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Création et modification d'un plat. Aucun allergène coché veut dire « aucun déclaré ».
class PlatRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:120', Rule::unique('plats', 'nom')->ignore($this->route('id'))],
            'type' => ['required', 'string', Rule::enum(TypePlat::class)],
            'description' => ['nullable', 'string', 'max:2000'],
            'allergenes' => ['nullable', 'array'],
            'allergenes.*' => ['integer', 'distinct', 'exists:allergenes,id'],
        ];
    }
}
