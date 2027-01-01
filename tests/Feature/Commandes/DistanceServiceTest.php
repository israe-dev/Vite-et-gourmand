<?php

namespace Tests\Feature\Commandes;

use App\Exceptions\CommandeImpossible;
use App\Services\DistanceService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\FauxIgn;
use Tests\TestCase;

class DistanceServiceTest extends TestCase
{
    use FauxIgn;

    private function distance(): float
    {
        return app(DistanceService::class)->depuisAtelier('60 avenue de Test', '33700', 'Mérignac');
    }

    public function test_la_distance_vient_de_l_ign_au_depart_de_l_atelier(): void
    {
        $this->ignRepond(km: 9.404);

        $this->assertSame(9.4, $this->distance());
        Http::assertSent(fn ($demande) => ($demande['start'] ?? null) === '-0.565663,44.829204' && $demande['end'] === '-0.65,44.84');
    }

    public function test_bordeaux_est_reconnu_par_son_code_de_commune(): void
    {
        $this->ignRepond(commune: '33063');

        $this->assertSame(0.0, $this->distance());
        Http::assertSentCount(1);
    }

    #[TestWith([0.69, 'housenumber'])]
    #[TestWith([0.95, 'municipality'])]
    public function test_une_adresse_mal_reconnue_est_refusee(float $score, string $type): void
    {
        $this->ignRepond(score: $score, type: $type);

        $this->expectException(CommandeImpossible::class);
        $this->expectExceptionMessage('introuvable');
        $this->distance();
    }

    public function test_une_distance_trouvee_est_gardee_une_heure(): void
    {
        $this->ignRepond();
        $this->distance();
        $this->distance();
        Http::assertSentCount(2);

        $this->travel(61)->minutes();
        $this->distance();
        Http::assertSentCount(4);
    }

    public function test_la_cle_du_cache_ne_contient_pas_l_adresse(): void
    {
        $this->ignRepond();
        Cache::spy();
        $this->distance();

        Cache::shouldHaveReceived('remember')->withArgs(fn ($cle) => preg_match('/^distance:[0-9a-f]{64}$/', $cle) === 1);
    }

    public function test_une_panne_n_est_pas_gardee_et_le_journal_ne_contient_pas_l_adresse(): void
    {
        $journal = Log::spy();
        $panne = true;
        Http::preventStrayRequests();
        Http::fake(function ($demande) use (&$panne) {
            return match (true) {
                $panne => Http::response('', 503),
                str_contains($demande->url(), 'geocodage') => Http::response(['features' => [[
                    'geometry' => ['coordinates' => [-0.65, 44.84]],
                    'properties' => ['citycode' => '33281', 'score' => 0.95, 'type' => 'housenumber'],
                ]]]),
                default => Http::response(['distance' => 9.4]),
            };
        });

        try {
            $this->distance();
            $this->fail('La panne aurait dû être signalée.');
        } catch (CommandeImpossible $refus) {
            $this->assertStringContainsString('indisponible', $refus->getMessage());
        }

        $journal->shouldHaveReceived('error')->withArgs(
            fn ($message, $details) => ! str_contains($message.json_encode($details), 'avenue')
        );

        $panne = false;
        $this->assertSame(9.4, $this->distance());
    }
}
