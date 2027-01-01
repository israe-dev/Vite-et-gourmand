<?php

namespace App\Repositories\Contrats;

use App\Models\Commande;
use DateTimeInterface;

interface StatistiqueRepositoryInterface
{
    // Crée le document de la commande, ou le remplace s'il existe déjà.
    public function enregistrer(Commande $commande): void;

    // Retire les documents dont la commande n'existe pas dans MySQL.
    public function garderSeulement(array $idsDesCommandes): void;

    // Titres des menus déjà commandés, classés par numéro de menu.
    public function menus(): array;

    // Nombre de commandes et chiffre d'affaires de chaque menu. $fin n'est pas compris dans la période.
    public function parMenu(?int $menuId, ?DateTimeInterface $debut, ?DateTimeInterface $fin): array;
}
