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

    // Une seule étape possible après chaque statut. Un prêt oblige à attendre le retour du matériel.
    public function suivant(bool $avecPret): ?self
    {
        return match ($this) {
            self::EnAttente => self::Acceptee,
            self::Acceptee => self::EnPreparation,
            self::EnPreparation => self::EnCoursLivraison,
            self::EnCoursLivraison => self::Livree,
            self::Livree => $avecPret ? self::AttenteRetourMateriel : self::Terminee,
            self::AttenteRetourMateriel => self::Terminee,
            self::Terminee, self::Annulee => null,
        };
    }

    // Une fois la livraison partie, il est trop tard pour annuler.
    public function annulable(): bool
    {
        return in_array($this, [self::EnAttente, self::Acceptee, self::EnPreparation], true);
    }
}
