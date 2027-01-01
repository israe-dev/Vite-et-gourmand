<?php

namespace App\Http\Requests\Employe;

use App\Models\Horaire;
use Illuminate\Foundation\Http\FormRequest;

// Champs etat_1, ouverture_1, fermeture_1 pour lundi, jusqu'à 7 pour dimanche.
class HorairesRequest extends FormRequest
{
    public function rules(): array
    {
        $regles = [];

        foreach (range(1, 7) as $jour) {
            $regles["etat_{$jour}"] = ['required', 'string', 'in:ouvert,ferme'];
            $regles["ouverture_{$jour}"] = ["exclude_unless:etat_{$jour},ouvert", 'required', 'date_format:H:i'];
            $regles["fermeture_{$jour}"] = ["exclude_unless:etat_{$jour},ouvert", 'required', 'date_format:H:i', "after:ouverture_{$jour}"];
        }

        return $regles;
    }

    public function attributes(): array
    {
        $noms = [];

        foreach (Horaire::JOURS as $jour => $nom) {
            $noms["etat_{$jour}"] = "état ({$nom})";
            $noms["ouverture_{$jour}"] = "heure d'ouverture ({$nom})";
            $noms["fermeture_{$jour}"] = "heure de fermeture ({$nom})";
        }

        return $noms;
    }

    // Lignes prêtes pour la table horaires. Un jour fermé n'a pas d'heure.
    public function jours(): array
    {
        return array_map(fn (int $jour) => [
            'jour' => $jour,
            'heure_ouverture' => $this->validated("ouverture_{$jour}"),
            'heure_fermeture' => $this->validated("fermeture_{$jour}"),
        ], range(1, 7));
    }
}
