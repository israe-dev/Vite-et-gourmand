<?php

namespace App\Http\Controllers\Compte;

use App\Http\Controllers\Controller;
use App\Http\Requests\InscriptionRequest;
use App\Mail\Bienvenue;
use App\Repositories\Contrats\UtilisateurRepositoryInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class InscriptionController extends Controller
{
    public function create(): View
    {
        return view('comptes.inscription');
    }

    public function store(InscriptionRequest $request, UtilisateurRepositoryInterface $utilisateurs): RedirectResponse
    {
        $utilisateur = $utilisateurs->creerClient($request->validated());

        Auth::login($utilisateur);
        $request->session()->regenerate();

        // Le compte existe déjà : une panne d'e-mail ne doit pas faire croire à un échec.
        try {
            Mail::to($utilisateur->email)->send(new Bienvenue($utilisateur));
        } catch (Throwable $erreur) {
            Log::error('E-mail de bienvenue non envoyé', ['utilisateur' => $utilisateur->id, 'erreur' => $erreur::class]);
        }

        return redirect()->intended(route('profil'))->with('succes', 'Votre compte est créé. Bienvenue !');
    }
}
