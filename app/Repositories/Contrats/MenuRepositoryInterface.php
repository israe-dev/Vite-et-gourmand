<?php

namespace App\Repositories\Contrats;

use App\Models\ImageMenu;
use App\Models\Menu;
use Illuminate\Database\Eloquent\Collection;

interface MenuRepositoryInterface
{
    // Filtres possibles : prix_max, fourchette, theme, regime, personnes.
    public function rechercher(array $filtres): Collection;

    public function pourAccueil(int $nombre): Collection;

    public function trouverActif(int $id): Menu;

    // Pour l'équipe : menus actifs et désactivés.
    public function tous(): Collection;

    public function trouver(int $id): Menu;

    public function themes(): Collection;

    public function regimes(): Collection;

    // À appeler dans une transaction : deux clients ne peuvent pas prendre la dernière place.
    public function verrouiller(int $id): Menu;

    // Une quantité négative retire du stock.
    public function ajouterAuStock(int $id, int $quantite): void;

    public function creer(array $donnees, array $plats): Menu;

    public function modifier(Menu $menu, array $donnees, array $plats): void;

    public function dejaCommande(Menu $menu): bool;

    public function changerActif(Menu $menu, bool $actif): void;

    public function supprimer(Menu $menu): void;

    public function photos(Menu $menu): Collection;

    // Une photo est toujours cherchée dans son menu.
    public function trouverPhoto(int $menuId, int $photoId): ImageMenu;

    public function ajouterPhoto(Menu $menu, string $chemin, string $texte): void;

    public function modifierPhoto(ImageMenu $photo, string $chemin, string $texte): void;

    public function supprimerPhoto(ImageMenu $photo): void;

    // Échange la photo avec celle qui la précède.
    public function avancerPhoto(Menu $menu, int $photoId): void;
}
