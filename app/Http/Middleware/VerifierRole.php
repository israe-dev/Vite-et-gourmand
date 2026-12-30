<?php

namespace App\Http\Middleware;

use App\Enums\RoleUtilisateur;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifierRole
{
    // Exemple dans une route : ->middleware('role:employe,administrateur')
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $autorises = array_map(RoleUtilisateur::from(...), $roles);

        abort_unless($request->user()->aRole(...$autorises), 403);

        return $next($request);
    }
}
