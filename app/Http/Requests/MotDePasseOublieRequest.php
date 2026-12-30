<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MotDePasseOublieRequest extends FormRequest
{
    public function rules(): array
    {
        return ['email' => ['required', 'string', 'ascii', 'email', 'max:191']];
    }
}
