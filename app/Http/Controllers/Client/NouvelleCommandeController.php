<?php

namespace App\Http\Controllers\Client;

use App\Exceptions\CommandeImpossible;
use App\Http\Controllers\Controller;
use App\Http\Requests\CommandeRequest;
use App\Http\Requests\PrixRequest;
use App\Repositories\Contrats\MenuRepositoryInterface;
use App\Services\CommandeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NouvelleCommandeController extends Controller
{
    public function __construct(private CommandeService $service, private MenuRepositoryInterface $menus) {}

    public function create(Request $request, int $id): View|RedirectResponse
    {
        $menu = $this->menus->trouverActif($id);

        if (! $menu->disponible()) {
            return redirect()->route('menus.detail', $id)->with('erreur', 'Ce menu est épuisé pour le moment.');
        }

        return view('commandes.formulaire', ['menu' => $menu, 'client' => $request->user()]);
    }

    // Fragment HTML demandé par public/js/commande.js.
    public function prix(PrixRequest $request, int $id): View
    {
        try {
            return view('commandes.prix', ['devis' => $this->service->devis($this->menus->trouverActif($id), $request->validated())]);
        } catch (CommandeImpossible $refus) {
            return view('commandes.prix-indisponible', ['message' => $refus->getMessage()]);
        }
    }

    public function recapituler(CommandeRequest $request): View|RedirectResponse
    {
        try {
            $devis = $this->service->devis($request->menu(), $request->validated());
        } catch (CommandeImpossible $refus) {
            return $this->retourAuFormulaire($request, $refus);
        }

        // Le lien « Corriger » retrouve ainsi la saisie.
        $request->flash();

        return view('commandes.recapitulatif', [
            'menu' => $request->menu(),
            'livraison' => $request->validated(),
            'devis' => $devis,
            'cle' => (string) Str::uuid(),
        ]);
    }

    public function store(CommandeRequest $request, int $id): RedirectResponse
    {
        // Sans la clé du récapitulatif, la demande ne vient pas de notre page.
        abort_unless(Str::isUuid($request->input('cle')), 419);

        try {
            $commande = $this->service->creer($request->user(), $id, $request->validated(), $request->input('cle'));
        } catch (CommandeImpossible $refus) {
            return $this->retourAuFormulaire($request, $refus);
        }

        return redirect()->route('commandes.detail', $commande->id)
            ->with('succes', "Votre commande {$commande->reference} est enregistrée.");
    }

    private function retourAuFormulaire(CommandeRequest $request, CommandeImpossible $refus): RedirectResponse
    {
        return redirect()->route('commande.creer', $request->route('id'))->withInput()->with('erreur', $refus->getMessage());
    }
}
