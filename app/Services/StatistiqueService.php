<?php

namespace App\Services;

use App\Models\Commande;
use App\Repositories\Contrats\CommandeRepositoryInterface;
use App\Repositories\Contrats\StatistiqueRepositoryInterface;
use Illuminate\Support\Facades\Log;
use Throwable;

class StatistiqueService
{
    public function __construct(
        private StatistiqueRepositoryInterface $statistiques,
        private CommandeRepositoryInterface $commandes,
    ) {}

    // MySQL fait foi : si MongoDB est en panne, la commande est gardée et la copie sera refaite plus tard.
    public function copier(Commande $commande): void
    {
        try {
            $this->statistiques->enregistrer($commande);
        } catch (Throwable $erreur) {
            Log::error('Statistique non enregistrée', ['commande' => $commande->id, 'erreur' => $erreur::class]);
        }
    }

    // Lit MySQL, écrit seulement dans MongoDB. Peut être relancée sans créer de doublon.
    public function reconstruire(): int
    {
        $ids = [];

        foreach ($this->commandes->toutes() as $commande) {
            $this->statistiques->enregistrer($commande);
            $ids[] = $commande->id;
        }

        $this->statistiques->garderSeulement($ids);

        return count($ids);
    }
}
