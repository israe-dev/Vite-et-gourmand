<?php

namespace App\Http\Controllers\Employe;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employe\PlatRequest;
use App\Repositories\PlatRepository;
use App\Services\CatalogueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PlatController extends Controller
{
    public function __construct(private CatalogueService $catalogue, private PlatRepository $plats) {}

    public function index(): View
    {
        return view('equipe.plats.liste', ['plats' => $this->plats->tous()]);
    }

    public function create(): View
    {
        return view('equipe.plats.formulaire', ['plat' => null, 'allergenes' => $this->plats->allergenes()]);
    }

    public function store(PlatRequest $request): RedirectResponse
    {
        $this->catalogue->creerPlat($request->safe()->except('allergenes'), $request->validated('allergenes') ?? []);

        return redirect()->route('employe.plats')->with('succes', 'Le plat est créé. Ajoutez-le à un menu pour le montrer sur le site.');
    }

    public function edit(int $id): View
    {
        return view('equipe.plats.formulaire', ['plat' => $this->plats->trouver($id), 'allergenes' => $this->plats->allergenes()]);
    }

    public function update(PlatRequest $request, int $id): RedirectResponse
    {
        $this->catalogue->modifierPlat($this->plats->trouver($id), $request->safe()->except('allergenes'), $request->validated('allergenes') ?? []);

        return redirect()->route('employe.plats')->with('succes', 'Le plat est modifié dans tous ses menus.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $supprime = $this->catalogue->retirerPlat($id);

        return redirect()->route('employe.plats')->with('succes', $supprime
            ? 'Le plat est supprimé.'
            : 'Ce plat est utilisé dans un menu : il est désactivé, pas supprimé. Il n\'apparaît plus sur le site.');
    }

    public function reactiver(int $id): RedirectResponse
    {
        $this->plats->changerActif($this->plats->trouver($id), true);

        return redirect()->route('employe.plats')->with('succes', 'Le plat est de nouveau visible dans ses menus.');
    }
}
