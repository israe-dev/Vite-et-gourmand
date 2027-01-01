<?php

namespace Tests\Unit;

use App\Support\Affichage;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AffichageTest extends TestCase
{
    #[TestWith(['2026-12-29', '29 décembre 2026'])]
    #[TestWith(['2027-01-01', '1er janvier 2027'])]
    #[TestWith(['2027-01-11', '11 janvier 2027'])]
    public function test_une_date_est_ecrite_en_francais(string $date, string $attendu): void
    {
        $this->assertSame($attendu, Affichage::date(Carbon::parse($date)));
    }

    public function test_les_montants_et_les_heures_sont_ecrits_en_francais(): void
    {
        $this->assertSame("24,00\u{A0}€", Affichage::euros('24.00'));
        $this->assertSame("1\u{A0}012,50\u{A0}€", Affichage::centimes(101250));
        $this->assertSame("19\u{A0}h\u{A0}30", Affichage::heure('19:30:00'));
    }
}
