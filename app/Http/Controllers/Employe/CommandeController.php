<?php

namespace App\Http\Controllers\Employe;

use App\Enums\ModeContact;
use App\Enums\StatutCommande;
use App\Exceptions\CommandeImpossible;
use App\Http\Controllers\Controller;
use App\Http\Requests\Employe\AnnulationRequest;
use App\Http\Requests\Employe\FiltresCommandeRequest;
use App\Http\Requests\Employe\PretRequest;
use App\Http\Requests\Employe\StatutRequest;
use App\Models\Commande;
use App\Repositories\Contrats\CommandeRepositoryInterface;
use App\Services\CommandeService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// Commandes de tous les clients. Le rôle est vérifié dans routes/web.php.
class CommandeController extends Controller
{
    public function __construct(private CommandeService $service) {}

    public function index(FiltresCommandeRequest $request, CommandeRepositoryInterface $commandes): View
    {
        return view('equipe.commandes.liste', [
            'commandes' => $commandes->rechercher($request->validated()),
            'filtres' => $request->validated(),
        ]);
    }

    public function show(Commande $commande): View
    {
        return view('equipe.commandes.detail', ['commande' => $commande]);
    }

    public function changerStatut(StatutRequest $request, Commande $commande): RedirectResponse
    {
        $nouveau = $request->enum('nouveau_statut', StatutCommande::class);

        return $this->tenter($commande, "La commande est au statut « {$nouveau->libelle()} ».",
            fn () => $this->service->changerStatut($commande, $nouveau, $request->user()));
    }

    public function annuler(AnnulationRequest $request, Commande $commande): RedirectResponse
    {
        return $this->tenter($commande, 'La commande est annulée.',
            fn () => $this->service->annulerParEquipe($commande, $request->user(), $request->validated('motif'), $request->enum('mode_contact', ModeContact::class)));
    }

    public function enregistrerPret(PretRequest $request, Commande $commande): RedirectResponse
    {
        return $this->tenter($commande, 'Le prêt de matériel est enregistré.',
            fn () => $this->service->enregistrerPret($commande, $request->validated('materiel')));
    }

    // Revient à la commande avec le message de réussite, ou avec la raison du refus.
    private function tenter(Commande $commande, string $reussite, Closure $action): RedirectResponse
    {
        $retour = redirect()->route('employe.commandes.detail', $commande->id);

        try {
            $action();
        } catch (CommandeImpossible $refus) {
            return $retour->withInput()->with('erreur', $refus->getMessage());
        }

        return $retour->with('succes', $reussite);
    }
}
