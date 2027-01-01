<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EmployeRequest;
use App\Mail\CompteEmploye;
use App\Repositories\Contrats\UtilisateurRepositoryInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class EmployeController extends Controller
{
    public function __construct(private UtilisateurRepositoryInterface $utilisateurs) {}

    public function index(): View
    {
        return view('administration.employes', ['employes' => $this->utilisateurs->employes()]);
    }

    public function create(): View
    {
        return view('administration.nouvel-employe');
    }

    public function store(EmployeRequest $request): RedirectResponse
    {
        $employe = $this->utilisateurs->creerEmploye($request->validated('email'), $request->validated('password'));
        $retour = redirect()->route('admin.employes');

        try {
            Mail::to($employe->email)->send(new CompteEmploye($employe->email));
        } catch (Throwable $erreur) {
            Log::error('E-mail de compte employé non envoyé', ['utilisateur' => $employe->id, 'erreur' => $erreur::class]);

            return $retour->with('succes', 'Le compte est créé, mais l\'e-mail n\'a pas pu être envoyé. Prévenez l\'employé vous-même.');
        }

        return $retour->with('succes', 'Le compte est créé. Donnez vous-même le mot de passe à l\'employé : il n\'est pas dans l\'e-mail.');
    }

    // trouverEmploye affiche la page 404 si le compte n'est pas un compte employé.
    public function desactiver(int $id): RedirectResponse
    {
        $this->utilisateurs->changerActif($this->utilisateurs->trouverEmploye($id), false);

        return redirect()->route('admin.employes')->with('succes', 'Le compte est désactivé. L\'employé n\'a plus accès au site.');
    }

    public function reactiver(int $id): RedirectResponse
    {
        $this->utilisateurs->changerActif($this->utilisateurs->trouverEmploye($id), true);

        return redirect()->route('admin.employes')->with('succes', 'Le compte est réactivé.');
    }
}
