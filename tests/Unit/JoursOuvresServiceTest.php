<?php

namespace Tests\Unit;

use App\Services\JoursOuvresService;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

// Calcul pur : ni Laravel, ni base de données.
class JoursOuvresServiceTest extends TestCase
{
    #[TestWith(['2026-11-14', '2026-11-27'], 'départ un samedi, deux week-ends')]
    #[TestWith(['2026-12-18', '2027-01-05'], 'Noël et le jour de l\'an, comme dans les données de départ')]
    #[TestWith(['2027-03-22', '2027-04-06'], 'lundi de Pâques 29 mars 2027')]
    #[TestWith(['2027-07-08', '2027-07-23'], '14 juillet')]
    public function test_dix_jours_ouvres_comptes_a_partir_du_lendemain(string $depart, string $attendu): void
    {
        $limite = (new JoursOuvresService)->ajouter(CarbonImmutable::parse($depart), 10);

        $this->assertSame($attendu, $limite->format('Y-m-d'));
    }

    // Dates mobiles vérifiées dans un calendrier.
    #[TestWith(['2026-04-06'], 'lundi de Pâques 2026')]
    #[TestWith(['2026-05-14'], 'Ascension 2026')]
    #[TestWith(['2026-05-25'], 'lundi de Pentecôte 2026')]
    #[TestWith(['2027-03-29'], 'lundi de Pâques 2027')]
    #[TestWith(['2027-05-06'], 'Ascension 2027')]
    #[TestWith(['2027-05-17'], 'lundi de Pentecôte 2027')]
    #[TestWith(['2028-04-17'], 'lundi de Pâques 2028')]
    #[TestWith(['2027-11-01'], 'Toussaint')]
    #[TestWith(['2027-01-02'], 'samedi')]
    #[TestWith(['2027-01-03'], 'dimanche')]
    public function test_un_jour_ferie_ou_un_week_end_n_est_pas_ouvre(string $jour): void
    {
        $this->assertFalse((new JoursOuvresService)->estOuvre(CarbonImmutable::parse($jour)));
    }

    public function test_un_mardi_ordinaire_est_ouvre(): void
    {
        $this->assertTrue((new JoursOuvresService)->estOuvre(CarbonImmutable::parse('2027-03-30')));
    }
}
