<?php

namespace App\Repositories;

use App\Models\Horaire;
use Illuminate\Database\Eloquent\Collection;

class HoraireRepository
{
    public function tous(): Collection
    {
        return Horaire::orderBy('jour')->get();
    }

    // Une seule requête pour les 7 jours : ils changent tous, ou aucun.
    public function enregistrer(array $jours): void
    {
        Horaire::upsert($jours, ['jour'], ['heure_ouverture', 'heure_fermeture']);
    }
}
