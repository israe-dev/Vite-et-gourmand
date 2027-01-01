<?php

namespace App\Http\Controllers\Employe;

use App\Http\Controllers\Controller;
use App\Repositories\AvisRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AvisController extends Controller
{
    public function __construct(private AvisRepository $avis) {}

    public function index(): View
    {
        return view('equipe.avis', ['avis' => $this->avis->enAttente()]);
    }

    // Une adresse par décision : le navigateur n'envoie jamais le statut de l'avis.
    public function valider(Request $request, int $id): RedirectResponse
    {
        return $this->retour($this->avis->moderer($id, 'valide', $request->user()), 'L\'avis est publié sur l\'accueil.');
    }

    public function refuser(Request $request, int $id): RedirectResponse
    {
        return $this->retour($this->avis->moderer($id, 'refuse', $request->user()), 'L\'avis est refusé : il ne sera pas publié.');
    }

    private function retour(bool $fait, string $message): RedirectResponse
    {
        return redirect()->route('employe.avis')->with(...($fait ? ['succes', $message] : ['erreur', 'Cet avis a déjà été traité.']));
    }
}
