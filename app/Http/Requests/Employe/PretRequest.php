<?php

namespace App\Http\Requests\Employe;

use Illuminate\Foundation\Http\FormRequest;

class PretRequest extends FormRequest
{
    public function rules(): array
    {
        return ['materiel' => ['required', 'string', 'min:3', 'max:255']];
    }
}
