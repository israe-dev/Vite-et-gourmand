<?php

namespace App\Http\Controllers\Compte;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfilRequest;
use App\Repositories\Contrats\UtilisateurRepositoryInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function edit(Request $request): View
    {
        return view('comptes.profil', ['utilisateur' => $request->user()]);
    }

    // Aucun identifiant dans l'adresse : chacun ne peut modifier que son propre compte.
    public function update(ProfilRequest $request, UtilisateurRepositoryInterface $utilisateurs): RedirectResponse
    {
        $utilisateurs->modifierProfil($request->user(), Arr::except($request->validated(), 'mot_de_passe_actuel'));

        return redirect()->route('profil')->with('succes', 'Votre profil est à jour.');
    }
}
