<?php

namespace App\Enums;

enum StatutCommande: string
{
    case EnAttente = 'en_attente';
    case Acceptee = 'acceptee';
    case EnPreparation = 'en_preparation';
    case EnCoursLivraison = 'en_cours_livraison';
    case Livree = 'livree';
    case AttenteRetourMateriel = 'attente_retour_materiel';
    case Terminee = 'terminee';
    case Annulee = 'annulee';

    public function libelle(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::Acceptee => 'Acceptée',
            self::EnPreparation => 'En préparation',
            self::EnCoursLivraison => 'En cours de livraison',
            self::Livree => 'Livrée',
            self::AttenteRetourMateriel => 'En attente du retour de matériel',
            self::Terminee => 'Terminée',
            self::Annulee => 'Annulée',
        };
    }
}
