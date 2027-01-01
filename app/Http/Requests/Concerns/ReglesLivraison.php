<?php

namespace App\Http\Requests\Concerns;

use App\Models\Menu;
use App\Support\Affichage;

// Partagé par le prix en direct, la commande et sa modification.
trait ReglesLivraison
{
    protected function reglesPrix(Menu $menu): array
    {
        return [
            'nombre_personnes' => ['required', 'integer', 'min:'.$menu->nb_personnes_minimum, 'max:1000'],
            'adresse_livraison' => ['required', 'string', 'max:255'],
            'code_postal_livraison' => ['required', 'string', 'regex:/^\d{5}$/'],
            'ville_livraison' => ['required', 'string', 'max:100'],
        ];
    }

    protected function reglesDate(Menu $menu): array
    {
        return [
            'date_prestation' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$menu->premiereDatePossible()->format('Y-m-d')],
            'heure_livraison' => ['required', 'date_format:H:i'],
        ];
    }

    // Sans cela, le message afficherait la date au format 2027-01-04.
    protected function messageDate(Menu $menu): array
    {
        $date = Affichage::date($menu->premiereDatePossible());

        return ['date_prestation.after_or_equal' => "Ce menu se commande au moins {$menu->delai_commande_jours} jours à l'avance : choisissez une date à partir du {$date}."];
    }
}
