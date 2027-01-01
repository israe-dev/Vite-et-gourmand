<?php

namespace Tests\Unit;

use App\Services\TarificationService;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

// Calcul pur : ni Laravel, ni base de données.
class TarificationServiceTest extends TestCase
{
    public function test_le_jeu_d_essai_donne_161_75_euros(): void
    {
        $devis = (new TarificationService)->calculer('21.00', 8, 2, 9.40);

        $this->assertSame(1680, $devis->remise);
        $this->assertSame(15120, $devis->prixMenu());
        $this->assertSame(1055, $devis->prixLivraison);
        $this->assertSame(16175, $devis->total());
    }

    // Menu à 24 € avec 4 personnes au minimum.
    #[TestWith([4, 0, 9600])]
    #[TestWith([8, 0, 19200])]
    #[TestWith([9, 10, 19440])]
    public function test_la_remise_commence_a_5_personnes_de_plus_que_le_minimum(int $nombre, int $taux, int $prixMenu): void
    {
        $devis = (new TarificationService)->calculer('24.00', $nombre, 4, 0.0);

        $this->assertSame($taux, $devis->tauxRemise);
        $this->assertSame($prixMenu, $devis->prixMenu());
    }

    #[TestWith([0.0, 500])]
    #[TestWith([1.0, 559])]
    #[TestWith([38.20, 2754])]
    public function test_la_livraison_coute_5_euros_plus_59_centimes_par_kilometre(float $km, int $attendu): void
    {
        $this->assertSame($attendu, (new TarificationService)->calculer('24.00', 4, 4, $km)->prixLivraison);
    }

    public function test_les_colonnes_sont_en_euros_et_sans_total(): void
    {
        $this->assertSame([
            'distance_km' => 9.4,
            'prix_unitaire' => '21.00',
            'taux_remise' => 10,
            'prix_menu' => '151.20',
            'prix_livraison' => '10.55',
        ], (new TarificationService)->calculer('21.00', 8, 2, 9.40)->colonnes());
    }
}
