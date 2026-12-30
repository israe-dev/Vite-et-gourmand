<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerifierCompteActif
{
    // Le compte est relu à chaque page : une désactivation coupe aussi une session déjà ouverte.
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null || $request->user()->actif) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('connexion')->with('erreur', 'Votre session a pris fin.');
    }
}
