<?php

namespace App\Console\Commands;

use App\Services\StatistiqueService;
use Illuminate\Console\Command;

class ReconstruireStatistiques extends Command
{
    protected $signature = 'statistiques:reconstruire';

    protected $description = 'Refait la copie MongoDB des commandes à partir de MySQL';

    public function handle(StatistiqueService $statistiques): int
    {
        $this->info($statistiques->reconstruire().' commandes copiées dans MongoDB.');

        return self::SUCCESS;
    }
}
