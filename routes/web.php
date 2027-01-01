<?php

use App\Http\Controllers\AccueilController;
use App\Http\Controllers\Compte\ConnexionController;
use App\Http\Controllers\Compte\InscriptionController;
use App\Http\Controllers\Compte\MotDePasseController;
use App\Http\Controllers\Compte\ProfilController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\MenuController;
use Illuminate\Support\Facades\Route;

// Site public
Route::get('/', AccueilController::class)->name('accueil');
Route::get('/menus', [MenuController::class, 'index'])->name('menus');
Route::get('/menus/filtrer', [MenuController::class, 'filtrer'])->name('menus.filtrer');
Route::get('/menus/{id}', [MenuController::class, 'show'])->where('id', '[0-9]{1,9}')->name('menus.detail');
Route::get('/contact', [ContactController::class, 'create'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:formulaire')->name('contact.envoyer');
Route::view('/mentions-legales', 'legal.mentions')->name('mentions');
Route::view('/cgv', 'legal.cgv')->name('cgv');
Route::view('/confidentialite', 'legal.confidentialite')->name('confidentialite');

// Visiteurs non connectés
Route::middleware('guest')->group(function () {
    Route::get('/inscription', [InscriptionController::class, 'create'])->name('inscription');
    Route::get('/connexion', [ConnexionController::class, 'create'])->name('connexion');
    Route::get('/mot-de-passe-oublie', [MotDePasseController::class, 'demander'])->name('mot-de-passe.demander');
    Route::get('/nouveau-mot-de-passe', [MotDePasseController::class, 'choisir'])->name('mot-de-passe.choisir');

    Route::middleware('throttle:formulaire')->group(function () {
        Route::post('/inscription', [InscriptionController::class, 'store'])->name('inscription.enregistrer');
        Route::post('/connexion', [ConnexionController::class, 'store'])->name('connexion.verifier');
        Route::post('/mot-de-passe-oublie', [MotDePasseController::class, 'envoyer'])->name('mot-de-passe.envoyer');
        Route::post('/nouveau-mot-de-passe', [MotDePasseController::class, 'enregistrer'])->name('mot-de-passe.enregistrer');
    });
});

// Tout compte connecté
Route::middleware('auth')->group(function () {
    Route::post('/deconnexion', [ConnexionController::class, 'destroy'])->name('deconnexion');
    Route::get('/mon-profil', [ProfilController::class, 'edit'])->name('profil');
    Route::put('/mon-profil', [ProfilController::class, 'update'])->middleware('throttle:formulaire')->name('profil.modifier');
});

// Employés et administrateur
Route::middleware(['auth', 'role:employe,administrateur'])->prefix('espace-employe')->name('employe.')->group(function () {
    Route::view('/', 'espace-employe.accueil')->name('accueil');
});
