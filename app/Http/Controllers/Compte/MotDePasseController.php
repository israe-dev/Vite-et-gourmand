<?php

namespace App\Http\Controllers\Compte;

use App\Http\Controllers\Controller;
use App\Http\Requests\MotDePasseOublieRequest;
use App\Http\Requests\NouveauMotDePasseRequest;
use App\Mail\LienMotDePasse;
use App\Models\Utilisateur;
use App\Repositories\Contrats\UtilisateurRepositoryInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class MotDePasseController extends Controller
{
    public function demander(): View
    {
        return view('comptes.mot-de-passe-oublie');
    }

    public function envoyer(MotDePasseOublieRequest $request): RedirectResponse
    {
        $compte = [...$request->validated(), 'actif' => true];

        Password::sendResetLink($compte, function (Utilisateur $utilisateur, string $jeton): void {
            try {
                Mail::to($utilisateur->email)->send(new LienMotDePasse($utilisateur->email, $jeton));
            } catch (Throwable $erreur) {
                Log::error('E-mail de mot de passe non envoyé', ['utilisateur' => $utilisateur->id, 'erreur' => $erreur::class]);
            }
        });

        // Toujours le même message : il ne dit pas si l'adresse est connue.
        return back()->with('succes', 'Si un compte existe pour cette adresse, un lien valable 15 minutes vient d\'être envoyé.');
    }

    public function choisir(Request $request): View
    {
        $jeton = $request->query('token');
        $email = $request->query('email');
        abort_unless(is_string($jeton) && is_string($email), 404);

        return view('comptes.nouveau-mot-de-passe', ['jeton' => $jeton, 'email' => $email]);
    }

    public function enregistrer(NouveauMotDePasseRequest $request, UtilisateurRepositoryInterface $utilisateurs): RedirectResponse
    {
        $resultat = Password::reset(
            [...$request->safe(['token', 'email', 'password']), 'actif' => true],
            fn (Utilisateur $utilisateur, string $motDePasse) => $utilisateurs->changerMotDePasse($utilisateur, $motDePasse),
        );

        if ($resultat !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Ce lien n\'est plus valable. Demandez-en un nouveau.']);
        }

        return redirect()->route('connexion')->with('succes', 'Votre mot de passe est changé. Vous pouvez vous connecter.');
    }
}
