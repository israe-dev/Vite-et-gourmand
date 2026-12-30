<?php

namespace App\Http\Requests\Concerns;

// Partagé par l'inscription et le profil, pour que les règles restent identiques.
trait ReglesCoordonnees
{
    protected function reglesCoordonnees(bool $obligatoires): array
    {
        $presence = $obligatoires ? 'required' : 'nullable';

        return [
            'nom' => [$presence, 'string', 'max:100'],
            'prenom' => [$presence, 'string', 'max:100'],
            'telephone' => [$presence, 'string', 'regex:/^0[1-9]\d{8}$/'],
            'adresse' => [$presence, 'string', 'max:255'],
            'code_postal' => [$presence, 'string', 'regex:/^\d{5}$/'],
            'ville' => [$presence, 'string', 'max:100'],
        ];
    }

    // « 06 12 34 56 78 » est accepté et enregistré sans espaces.
    protected function prepareForValidation(): void
    {
        $telephone = $this->input('telephone');

        if (is_string($telephone)) {
            $this->merge(['telephone' => preg_replace('/[\s.\-]/', '', $telephone)]);
        }
    }
}
