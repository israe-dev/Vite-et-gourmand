<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnTetesSecurite
{
    private const EN_TETES = [
        // data: seulement pour les icônes de Bootstrap, placées dans son fichier CSS.
        'Content-Security-Policy' => "default-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'",
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        // Un autre site ne reçoit jamais l'adresse de la page, qui peut contenir un jeton.
        'Referrer-Policy' => 'same-origin',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $reponse = $next($request);
        $reponse->headers->add(self::EN_TETES);

        return $reponse;
    }
}
