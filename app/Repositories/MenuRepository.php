<?php

namespace App\Repositories;

use App\Enums\FourchettePrix;
use App\Models\Menu;
use App\Models\Regime;
use App\Models\Theme;
use App\Repositories\Contrats\MenuRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class MenuRepository implements MenuRepositoryInterface
{
    // when() ajoute la condition seulement si le filtre est rempli.
    public function rechercher(array $filtres): Collection
    {
        return $this->actifs()
            ->when($filtres['prix_max'] ?? null, fn (Builder $q, $prix) => $q->where('prix_par_personne', '<=', $prix))
            ->when($filtres['fourchette'] ?? null, fn (Builder $q, $code) => $q->whereBetween('prix_par_personne', FourchettePrix::from($code)->bornes()))
            ->when($filtres['theme'] ?? null, fn (Builder $q, $id) => $q->where('theme_id', $id))
            ->when($filtres['regime'] ?? null, fn (Builder $q, $id) => $q->where('regime_id', $id))
            // Un groupe de 5 peut choisir tous les menus dont le minimum est 5 ou moins.
            ->when($filtres['personnes'] ?? null, fn (Builder $q, $nombre) => $q->where('nb_personnes_minimum', '<=', $nombre))
            ->orderBy('prix_par_personne')
            ->get();
    }

    public function pourAccueil(int $nombre): Collection
    {
        return $this->actifs()->where('stock_commandes', '>', 0)->orderBy('prix_par_personne')->limit($nombre)->get();
    }

    // findOrFail affiche la page 404 si le menu n'existe pas ou s'il est désactivé.
    public function trouverActif(int $id): Menu
    {
        return $this->actifs()
            ->with(['plats' => fn ($q) => $q->where('actif', true)->orderBy('nom'), 'plats.allergenes'])
            ->findOrFail($id);
    }

    public function themes(): Collection
    {
        return Theme::orderBy('libelle')->get();
    }

    public function regimes(): Collection
    {
        return Regime::orderBy('libelle')->get();
    }

    public function verrouiller(int $id): Menu
    {
        return Menu::lockForUpdate()->findOrFail($id);
    }

    public function ajouterAuStock(int $id, int $quantite): void
    {
        Menu::whereKey($id)->increment('stock_commandes', $quantite);
    }

    // Tout le site public passe par ici : un menu désactivé n'apparaît nulle part.
    private function actifs(): Builder
    {
        return Menu::with(['theme', 'regime', 'images'])->where('actif', true);
    }
}
