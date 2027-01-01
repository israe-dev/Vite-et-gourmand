<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ReglesLivraison;
use Illuminate\Foundation\Http\FormRequest;

class ModificationCommandeRequest extends FormRequest
{
    use ReglesLivraison;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('commande'));
    }

    public function rules(): array
    {
        $commande = $this->route('commande');
        $regles = [...$this->reglesPrix($commande->menu), ...$this->reglesDate($commande->menu)];

        // Garder la date déjà acceptée reste possible, même si le délai du menu est maintenant dépassé.
        if ($this->input('date_prestation') === $commande->date_prestation->format('Y-m-d')) {
            $regles['date_prestation'] = ['required', 'date_format:Y-m-d'];
        }

        return $regles;
    }

    public function messages(): array
    {
        return $this->messageDate($this->route('commande')->menu);
    }
}
