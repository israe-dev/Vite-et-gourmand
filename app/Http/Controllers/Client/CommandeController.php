<?php

namespace App\Http\Controllers\Client;

use App\Exceptions\CommandeImpossible;
use App\Http\Controllers\Controller;
use App\Http\Requests\ModificationCommandeRequest;
use App\Http\Requests\PrixRequest;
use App\Models\Commande;
use App\Repositories\Contrats\CommandeRepositoryInterface;
use App\Services\CommandeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Les droits sont vérifiés par CommandePolicy, appelée dans routes/web.php.
class CommandeController extends Controller
{
    public function __construct(private CommandeService $service) {}

    public function index(Request $request, CommandeRepositoryInterface $commandes): View
    {
        return view('commandes.liste', ['commandes' => $commandes->duClient($request->user())]);
    }

    public function show(Commande $commande): View
    {
        return view('commandes.detail', ['commande' => $commande]);
    }

    public function edit(Commande $commande): View
    {
        return view('commandes.modification', ['commande' => $commande]);
    }

    public function prix(PrixRequest $request, Commande $commande): View
    {
        try {
            return view('commandes.prix', ['devis' => $this->service->devisModification($commande, $request->validated())]);
        } catch (CommandeImpossible $refus) {
            return view('commandes.prix-indisponible', ['message' => $refus->getMessage()]);
        }
    }

    public function update(ModificationCommandeRequest $request, Commande $commande): RedirectResponse
    {
        try {
            $this->service->modifier($commande, $request->validated());
        } catch (CommandeImpossible $refus) {
            return back()->withInput()->with('erreur', $refus->getMessage());
        }

        return redirect()->route('commandes.detail', $commande->id)->with('succes', 'Votre commande est modifiée.');
    }

    public function annuler(Request $request, Commande $commande): RedirectResponse
    {
        try {
            $this->service->annulerParClient($commande, $request->user());
        } catch (CommandeImpossible $refus) {
            return back()->with('erreur', $refus->getMessage());
        }

        return redirect()->route('commandes.detail', $commande->id)->with('succes', 'Votre commande est annulée.');
    }
}
