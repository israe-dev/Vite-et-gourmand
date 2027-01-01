<?php

namespace App\Services;

use App\Support\Devis;

class TarificationService
{
    private const TAUX_REMISE = 10;

    private const PERSONNES_EN_PLUS_POUR_REMISE = 5;

    private const LIVRAISON_FIXE = 500;

    private const LIVRAISON_PAR_KM = 59;

    // $distanceKm vaut 0 à Bordeaux : il reste alors seulement les 5 € fixes.
    public function calculer(string $prixParPersonne, int $nombre, int $minimum, float $distanceKm): Devis
    {
        $prixUnitaire = (int) round((float) $prixParPersonne * 100);
        $avantRemise = $prixUnitaire * $nombre;
        $taux = $nombre >= $minimum + self::PERSONNES_EN_PLUS_POUR_REMISE ? self::TAUX_REMISE : 0;

        return new Devis(
            prixUnitaire: $prixUnitaire,
            nombrePersonnes: $nombre,
            tauxRemise: $taux,
            prixAvantRemise: $avantRemise,
            remise: $this->diviserParCent($avantRemise * $taux),
            distanceKm: $distanceKm,
            prixLivraison: self::LIVRAISON_FIXE + $this->diviserParCent(self::LIVRAISON_PAR_KM * (int) round($distanceKm * 100)),
        );
    }

    // Division entière arrondie au plus proche : 554,6 centimes deviennent 555.
    private function diviserParCent(int $valeur): int
    {
        return intdiv($valeur + 50, 100);
    }
}
