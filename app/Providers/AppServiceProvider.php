<?php

namespace App\Providers;

use App\Repositories\CommandeRepository;
use App\Repositories\Contrats\CommandeRepositoryInterface;
use App\Repositories\Contrats\MenuRepositoryInterface;
use App\Repositories\Contrats\StatistiqueRepositoryInterface;
use App\Repositories\Contrats\UtilisateurRepositoryInterface;
use App\Repositories\HoraireRepository;
use App\Repositories\MenuRepository;
use App\Repositories\StatistiqueRepository;
use App\Repositories\UtilisateurRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    // Laravel donne la classe de droite à celui qui demande l'interface de gauche.
    public array $bindings = [
        CommandeRepositoryInterface::class => CommandeRepository::class,
        MenuRepositoryInterface::class => MenuRepository::class,
        StatistiqueRepositoryInterface::class => StatistiqueRepository::class,
        UtilisateurRepositoryInterface::class => UtilisateurRepository::class,
    ];

    public function boot(): void
    {
        // Bloque migrate:fresh, migrate:refresh, migrate:reset, migrate:rollback et db:wipe.
        DB::prohibitDestructiveCommands();

        // 72 : bcrypt ignore ce qui dépasse 72 octets.
        Password::defaults(fn () => Password::min(10)->max(72)->mixedCase()->numbers()->symbols());

        // Une limite par formulaire et par adresse IP.
        RateLimiter::for('formulaire', fn (Request $request) => Limit::perMinute(10)
            ->by($request->route()->getName().'|'.$request->ip()));

        // Espace de l'équipe : plus large, car un employé traite plusieurs commandes de suite.
        RateLimiter::for('equipe', fn (Request $request) => Limit::perMinute(60)->by('equipe|'.$request->user()->id));

        // Prix en direct : chaque demande peut appeler l'IGN.
        RateLimiter::for('distance', fn (Request $request) => Limit::perMinute(30)->by($request->user()->id));

        // Un texte à la place d'un numéro donne une page 404, pas une erreur.
        Route::pattern('commande', '[0-9]{1,9}');
        Route::pattern('id', '[0-9]{1,9}');
        Route::pattern('photo', '[0-9]{1,9}');

        // {commande} dans une route : lue par le repository, puis vérifiée par CommandePolicy.
        Route::bind('commande', fn (string $id) => app(CommandeRepositoryInterface::class)->trouver((int) $id));

        View::composer(['partiels.pied', 'contact.formulaire'], fn ($vue) => $vue->with('horaires', app(HoraireRepository::class)->tous()));
    }
}
