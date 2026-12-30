<?php

use App\Http\Middleware\EnTetesSecurite;
use App\Http\Middleware\VerifierCompteActif;
use App\Http\Middleware\VerifierRole;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // En premier : les pages d'erreur reçoivent aussi les en-têtes.
        $middleware->prepend(EnTetesSecurite::class);

        // Un changement de mot de passe ferme les autres sessions du compte.
        $middleware->authenticateSessions();
        $middleware->web(append: [VerifierCompteActif::class]);

        $middleware->alias(['role' => VerifierRole::class]);
        $middleware->redirectGuestsTo(fn () => route('connexion'));
        $middleware->redirectUsersTo(fn () => route('accueil'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Le message d'origine contient les valeurs envoyées à la base (e-mail, adresse) :
        // on ne garde que la requête avec ses « ? » et le code d'erreur.
        $exceptions->report(function (QueryException $erreur): void {
            Log::error('Erreur SQL', ['code' => $erreur->getCode(), 'requete' => $erreur->getSql()]);
        })->stop();
    })->create();
