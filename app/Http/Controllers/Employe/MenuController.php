<?php

namespace App\Http\Controllers\Employe;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employe\MenuRequest;
use App\Repositories\Contrats\MenuRepositoryInterface;
use App\Repositories\PlatRepository;
use App\Services\CatalogueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function __construct(
        private CatalogueService $catalogue,
        private MenuRepositoryInterface $menus,
        private PlatRepository $plats,
    ) {}

    public function index(): View
    {
        return view('equipe.menus.liste', ['menus' => $this->menus->tous()]);
    }

    public function create(): View
    {
        return view('equipe.menus.formulaire', ['menu' => null, ...$this->choix()]);
    }

    public function store(MenuRequest $request): RedirectResponse
    {
        $menu = $this->catalogue->creerMenu($request->donnees(), $request->validated('plats'));

        return redirect()->route('employe.menus.photos', $menu->id)->with('succes', 'Le menu est créé et visible sur le site. Ajoutez maintenant une photo.');
    }

    public function edit(int $id): View
    {
        return view('equipe.menus.formulaire', ['menu' => $this->menus->trouver($id), ...$this->choix()]);
    }

    public function update(MenuRequest $request, int $id): RedirectResponse
    {
        $this->catalogue->modifierMenu($id, $request->donnees(), $request->validated('plats'), (int) $request->validated('stock_affiche'));

        return redirect()->route('employe.menus')->with('succes', 'Le menu est modifié. Les commandes déjà passées gardent leur prix.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $supprime = $this->catalogue->retirerMenu($id);

        return redirect()->route('employe.menus')->with('succes', $supprime
            ? 'Le menu est supprimé.'
            : 'Ce menu a déjà été commandé : il est désactivé, pas supprimé, pour garder les anciennes commandes.');
    }

    public function reactiver(int $id): RedirectResponse
    {
        $this->menus->changerActif($this->menus->trouver($id), true);

        return redirect()->route('employe.menus')->with('succes', 'Le menu est de nouveau visible sur le site.');
    }

    private function choix(): array
    {
        return ['themes' => $this->menus->themes(), 'regimes' => $this->menus->regimes(), 'plats' => $this->plats->tous()];
    }
}
