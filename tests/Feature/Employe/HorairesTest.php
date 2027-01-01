<?php

namespace Tests\Feature\Employe;

use App\Models\Horaire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\ComptesDeTest;
use Tests\TestCase;

class HorairesTest extends TestCase
{
    use ComptesDeTest;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->employe());
    }

    // Toute la semaine de 9 h à 18 h, sauf les changements demandés.
    private function semaine(array $changements = []): array
    {
        $saisie = [];

        foreach (range(1, 7) as $jour) {
            $saisie += ["etat_{$jour}" => 'ouvert', "ouverture_{$jour}" => '09:00', "fermeture_{$jour}" => '18:00'];
        }

        return [...$saisie, ...$changements];
    }

    public function test_le_pied_de_page_suit_les_nouveaux_horaires(): void
    {
        $this->put('/espace-employe/horaires', $this->semaine(['ouverture_1' => '10:30', 'etat_2' => 'ferme']))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('horaires', 7);
        $this->assertDatabaseHas('horaires', ['jour' => 2, 'heure_ouverture' => null, 'heure_fermeture' => null]);
        $this->get('/')->assertSeeInOrder(['Lundi', '10 h 30 à 18 h 00', 'Mardi', 'Fermé', 'Mercredi']);
    }

    #[TestWith(['fermeture_3', '08:00'])]
    #[TestWith(['fermeture_3', '09:00'])]
    #[TestWith(['ouverture_3', ''])]
    #[TestWith(['ouverture_3', '25:00'])]
    #[TestWith(['etat_3', 'peut-etre'])]
    public function test_une_erreur_sur_un_jour_ne_change_aucun_jour(string $champ, string $valeur): void
    {
        $avant = Horaire::orderBy('jour')->get()->toArray();

        $this->put('/espace-employe/horaires', $this->semaine([$champ => $valeur]))->assertSessionHasErrors();

        $this->assertSame($avant, Horaire::orderBy('jour')->get()->toArray());
    }
}
