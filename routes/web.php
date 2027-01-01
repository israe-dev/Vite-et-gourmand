<?php

use App\Http\Controllers\AccueilController;
use App\Http\Controllers\Admin\EmployeController;
use App\Http\Controllers\Admin\StatistiqueController;
use App\Http\Controllers\Client\AvisController;
use App\Http\Controllers\Client\CommandeController;
use App\Http\Controllers\Client\NouvelleCommandeController;
use App\Http\Controllers\Compte\ConnexionController;
use App\Http\Controllers\Compte\InscriptionController;
use App\Http\Controllers\Compte\MotDePasseController;
use App\Http\Controllers\Compte\ProfilController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\Employe;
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

// Clients
Route::middleware(['auth', 'role:utilisateur'])->group(function () {
    Route::prefix('commander/{id}')->where(['id' => '[0-9]{1,9}'])->name('commande.')->controller(NouvelleCommandeController::class)->group(function () {
        Route::get('/', 'create')->name('creer');
        Route::post('/prix', 'prix')->middleware('throttle:distance')->name('prix');
        Route::post('/recapitulatif', 'recapituler')->middleware('throttle:formulaire')->name('recapituler');
        Route::post('/', 'store')->middleware('throttle:formulaire')->name('enregistrer');
    });

    Route::get('/mes-commandes', [CommandeController::class, 'index'])->name('commandes.liste');

    // can : appelle CommandePolicy. Un client ne voit que ses propres commandes.
    Route::prefix('mes-commandes/{commande}')->where(['commande' => '[0-9]{1,9}'])->name('commandes.')->middleware('can:view,commande')->group(function () {
        Route::get('/', [CommandeController::class, 'show'])->name('detail');
        Route::post('/avis', [AvisController::class, 'store'])->middleware('throttle:formulaire')->name('avis');

        Route::middleware('can:update,commande')->group(function () {
            Route::get('/modifier', [CommandeController::class, 'edit'])->name('modifier');
            Route::put('/', [CommandeController::class, 'update'])->middleware('throttle:formulaire')->name('enregistrer');
            Route::post('/prix', [CommandeController::class, 'prix'])->middleware('throttle:distance')->name('prix');
            Route::post('/annulation', [CommandeController::class, 'annuler'])->middleware('throttle:formulaire')->name('annuler');
        });
    });
});

// Employés et administrateur
Route::middleware(['auth', 'role:employe,administrateur'])->prefix('espace-employe')->name('employe.')->group(function () {
    Route::view('/', 'espace-employe.accueil')->name('accueil');

    Route::get('/commandes', [Employe\CommandeController::class, 'index'])->name('commandes');
    Route::get('/commandes/{commande}', [Employe\CommandeController::class, 'show'])->name('commandes.detail');
    Route::get('/avis', [Employe\AvisController::class, 'index'])->name('avis');
    Route::get('/menus', [Employe\MenuController::class, 'index'])->name('menus');
    Route::get('/menus/creer', [Employe\MenuController::class, 'create'])->name('menus.creer');
    Route::get('/menus/{id}/modifier', [Employe\MenuController::class, 'edit'])->name('menus.modifier');
    Route::get('/menus/{id}/photos', [Employe\PhotoController::class, 'index'])->name('menus.photos');
    Route::get('/menus/{id}/photos/{photo}/modifier', [Employe\PhotoController::class, 'edit'])->name('menus.photos.modifier');
    Route::get('/plats', [Employe\PlatController::class, 'index'])->name('plats');
    Route::get('/plats/creer', [Employe\PlatController::class, 'create'])->name('plats.creer');
    Route::get('/plats/{id}/modifier', [Employe\PlatController::class, 'edit'])->name('plats.modifier');
    Route::get('/horaires', [Employe\HoraireController::class, 'edit'])->name('horaires');

    Route::middleware('throttle:equipe')->group(function () {
        Route::post('/commandes/{commande}/statut', [Employe\CommandeController::class, 'changerStatut'])->name('commandes.statut');
        Route::post('/commandes/{commande}/annulation', [Employe\CommandeController::class, 'annuler'])->name('commandes.annuler');
        Route::post('/commandes/{commande}/pret', [Employe\CommandeController::class, 'enregistrerPret'])->name('commandes.pret');
        Route::post('/avis/{id}/validation', [Employe\AvisController::class, 'valider'])->name('avis.valider');
        Route::post('/avis/{id}/refus', [Employe\AvisController::class, 'refuser'])->name('avis.refuser');
        Route::post('/menus', [Employe\MenuController::class, 'store'])->name('menus.ajouter');
        Route::put('/menus/{id}', [Employe\MenuController::class, 'update'])->name('menus.enregistrer');
        Route::delete('/menus/{id}', [Employe\MenuController::class, 'destroy'])->name('menus.supprimer');
        Route::post('/menus/{id}/reactivation', [Employe\MenuController::class, 'reactiver'])->name('menus.reactiver');
        Route::post('/menus/{id}/photos', [Employe\PhotoController::class, 'store'])->name('menus.photos.ajouter');
        Route::put('/menus/{id}/photos/{photo}', [Employe\PhotoController::class, 'update'])->name('menus.photos.enregistrer');
        Route::delete('/menus/{id}/photos/{photo}', [Employe\PhotoController::class, 'destroy'])->name('menus.photos.supprimer');
        Route::post('/menus/{id}/photos/{photo}/avancer', [Employe\PhotoController::class, 'avancer'])->name('menus.photos.avancer');
        Route::post('/plats', [Employe\PlatController::class, 'store'])->name('plats.ajouter');
        Route::put('/plats/{id}', [Employe\PlatController::class, 'update'])->name('plats.enregistrer');
        Route::delete('/plats/{id}', [Employe\PlatController::class, 'destroy'])->name('plats.supprimer');
        Route::post('/plats/{id}/reactivation', [Employe\PlatController::class, 'reactiver'])->name('plats.reactiver');
        Route::put('/horaires', [Employe\HoraireController::class, 'update'])->name('horaires.enregistrer');
    });
});

// Administrateur seulement
Route::middleware(['auth', 'role:administrateur'])->prefix('espace-admin')->name('admin.')->group(function () {
    Route::get('/employes', [EmployeController::class, 'index'])->name('employes');
    Route::get('/employes/creer', [EmployeController::class, 'create'])->name('employes.creer');
    Route::get('/statistiques', [StatistiqueController::class, 'index'])->name('statistiques');
    Route::get('/statistiques/filtrer', [StatistiqueController::class, 'filtrer'])->name('statistiques.filtrer');

    Route::middleware('throttle:equipe')->group(function () {
        Route::post('/employes', [EmployeController::class, 'store'])->name('employes.ajouter');
        Route::post('/employes/{id}/desactivation', [EmployeController::class, 'desactiver'])->name('employes.desactiver');
        Route::post('/employes/{id}/reactivation', [EmployeController::class, 'reactiver'])->name('employes.reactiver');
    });
});
