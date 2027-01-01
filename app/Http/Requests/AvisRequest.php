<?php

namespace App\Http\Requests;

use App\Models\Avis;
use Illuminate\Foundation\Http\FormRequest;

class AvisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', [Avis::class, $this->route('commande')]);
    }

    public function rules(): array
    {
        return [
            'note' => ['required', 'integer', 'between:1,5'],
            'commentaire' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }
}
