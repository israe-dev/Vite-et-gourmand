<?php

namespace App\Http\Controllers\Compte;

use App\Enums\RoleUtilisateur;
use App\Http\Controllers\Controller;
use App\Http\Requests\ConnexionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ConnexionController extends Controller
{
    private const ESSAIS_MAXIMUM = 5;

    private const ATTENTE_EN_SECONDES = 60;

    public function create(Request $request): View
    {
        // Le bouton Commander envoie seulement un numéro de menu : le retour reste toujours sur notre site.
        if (is_string($request->query('menu')) && ctype_digit($request->query('menu'))) {
            redirect()->setIntendedUrl(route('menus.detail', $request->query('menu')));
        }

        return view('comptes.connexion');
    }

    public function store(ConnexionRequest $request): RedirectResponse
    {
        $cle = $request->cleDesEssais();

        if (RateLimiter::tooManyAttempts($cle, self::ESSAIS_MAXIMUM)) {
            throw ValidationException::withMessages([
                'email' => 'Trop d\'essais. Réessayez dans '.RateLimiter::availableIn($cle).' secondes.',
            ]);
        }

        // Un compte désactivé reçoit le même refus qu'un mauvais mot de passe.
        if (! Auth::attempt([...$request->validated(), 'actif' => true])) {
            RateLimiter::hit($cle, self::ATTENTE_EN_SECONDES);

            throw ValidationException::withMessages(['email' => 'E-mail ou mot de passe incorrect.']);
        }

        RateLimiter::clear($cle);
        $request->session()->regenerate();

        $equipe = $request->user()->aRole(RoleUtilisateur::Employe, RoleUtilisateur::Administrateur);

        return redirect()->intended(route($equipe ? 'employe.accueil' : 'profil'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('accueil')->with('succes', 'Vous êtes déconnecté.');
    }
}
