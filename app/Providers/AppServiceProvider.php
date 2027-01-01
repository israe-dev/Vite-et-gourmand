<?php

namespace App\Providers;

use App\Repositories\Contrats\MenuRepositoryInterface;
use App\Repositories\Contrats\UtilisateurRepositoryInterface;
use App\Repositories\HoraireRepository;
use App\Repositories\MenuRepository;
use App\Repositories\UtilisateurRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    // Laravel donne la classe de droite à celui qui demande l'interface de gauche.
    public array $bindings = [
        MenuRepositoryInterface::class => MenuRepository::class,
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

        View::composer('partiels.pied', fn ($vue) => $vue->with('horaires', app(HoraireRepository::class)->tous()));
    }
}
