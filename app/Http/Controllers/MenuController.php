<?php

namespace App\Http\Controllers;

use App\Http\Requests\FiltresMenuRequest;
use App\Repositories\Contrats\MenuRepositoryInterface;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function __construct(private MenuRepositoryInterface $menus) {}

    // Page complète : fonctionne aussi sans JavaScript.
    public function index(FiltresMenuRequest $request): View
    {
        return view('menus.index', [
            ...$this->resultat($request),
            'filtres' => $request->validated(),
            'themes' => $this->menus->themes(),
            'regimes' => $this->menus->regimes(),
        ]);
    }

    // Seulement les cartes : demandé par public/js/filtres.js.
    public function filtrer(FiltresMenuRequest $request): View
    {
        return view('menus.liste', $this->resultat($request));
    }

    public function show(int $id): View
    {
        return view('menus.detail', ['menu' => $this->menus->trouverActif($id)]);
    }

    // Même liste et même annonce, avec ou sans JavaScript.
    private function resultat(FiltresMenuRequest $request): array
    {
        $menus = $this->menus->rechercher($request->validated());

        return [
            'menus' => $menus,
            'annonce' => match ($menus->count()) {
                0 => 'Aucun menu ne correspond à vos filtres.',
                1 => '1 menu trouvé.',
                default => $menus->count().' menus trouvés.',
            },
        ];
    }
}
