<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;   
use Illuminate\Support\ServiceProvider;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Bloque migrate:fresh, migrate:refresh, migrate:reset, migrate:rollback et db:wipe.
        DB::prohibitDestructiveCommands();
    }
}
