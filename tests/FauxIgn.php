<?php

namespace Tests;

use Illuminate\Support\Facades\Http;

// Remplace le service de l'IGN : les tests ne dépendent pas d'Internet.
trait FauxIgn
{
    protected function ignRepond(string $commune = '33281', float $km = 9.4, float $score = 0.95, string $type = 'housenumber'): void
    {
        // Un appel vers une autre adresse ferait échouer le test.
        Http::preventStrayRequests();
        Http::fake([
            'data.geopf.fr/geocodage/*' => Http::response(['features' => [[
                'geometry' => ['coordinates' => [-0.65, 44.84]],
                'properties' => ['citycode' => $commune, 'score' => $score, 'type' => $type],
            ]]]),
            'data.geopf.fr/navigation/*' => Http::response(['distance' => $km]),
        ]);
    }

    protected function ignEnPanne(): void
    {
        Http::preventStrayRequests();
        Http::fake(['data.geopf.fr/*' => Http::failedConnection()]);
    }
}
