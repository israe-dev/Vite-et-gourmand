<?php

namespace App\Support;

// Résultat d'un calcul de prix. Les montants sont en centimes, donc sans erreur d'arrondi.
readonly class Devis
{
    public function __construct(
        public int $prixUnitaire,
        public int $nombrePersonnes,
        public int $tauxRemise,
        public int $prixAvantRemise,
        public int $remise,
        public float $distanceKm,
        public int $prixLivraison,
    ) {}

    public function prixMenu(): int
    {
        return $this->prixAvantRemise - $this->remise;
    }

    public function total(): int
    {
        return $this->prixMenu() + $this->prixLivraison;
    }

    // Colonnes de la table commandes. « total » est absent : la base le calcule.
    public function colonnes(): array
    {
        return [
            'distance_km' => $this->distanceKm,
            'prix_unitaire' => $this->decimal($this->prixUnitaire),
            'taux_remise' => $this->tauxRemise,
            'prix_menu' => $this->decimal($this->prixMenu()),
            'prix_livraison' => $this->decimal($this->prixLivraison),
        ];
    }

    private function decimal(int $centimes): string
    {
        return number_format($centimes / 100, 2, '.', '');
    }
}
