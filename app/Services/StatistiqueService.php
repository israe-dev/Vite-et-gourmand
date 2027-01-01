<?php

namespace App\Services;

use App\Models\Commande;
use App\Repositories\Contrats\CommandeRepositoryInterface;
use App\Repositories\Contrats\StatistiqueRepositoryInterface;
use Carbon\CarbonImmutable;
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

    // Filtres possibles : menu, debut, fin (jours compris). Renvoie null si MongoDB ne répond pas.
    public function parMenu(array $filtres): ?array
    {
        $menu = isset($filtres['menu']) ? (int) $filtres['menu'] : null;
        $debut = isset($filtres['debut']) ? $this->minuitAParis($filtres['debut']) : null;
        // Le dernier jour est compris : on s'arrête juste avant le lendemain à minuit.
        $fin = isset($filtres['fin']) ? $this->minuitAParis($filtres['fin'])->addDay() : null;

        try {
            $lignes = $this->statistiques->parMenu($menu, $debut, $fin);

            return [
                'menus' => $this->statistiques->menus(),
                'lignes' => $lignes,
                'nombre' => array_sum(array_column($lignes, 'nombre')),
                'ca' => array_sum(array_column($lignes, 'ca')),
            ];
        } catch (Throwable $erreur) {
            Log::error('Statistiques indisponibles', ['erreur' => $erreur::class]);

            return null;
        }
    }

    // MongoDB garde les dates en temps universel : minuit à Paris y est 22 h ou 23 h la veille.
    private function minuitAParis(string $jour): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $jour, 'Europe/Paris');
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
