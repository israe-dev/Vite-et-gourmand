<?php

namespace App\Http\Requests\Employe;

use App\Enums\ModeContact;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnnulationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'motif' => ['required', 'string', 'min:5', 'max:500'],
            'mode_contact' => ['required', 'string', Rule::enum(ModeContact::class)],
        ];
    }
}
