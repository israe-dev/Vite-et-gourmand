<?php

namespace Tests\Feature\Commandes;

use App\Models\Avis;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\ComptesDeTest;
use Tests\TestCase;

// Commande 1 : terminée, client 4. Commande 6 : pas encore terminée, même client.
class AvisTest extends TestCase
{
    use ComptesDeTest;

    private const AVIS = ['note' => 4, 'commentaire' => 'Un repas de test très réussi.'];

    protected function setUp(): void
    {
        parent::setUp();
        Avis::where('commande_id', 1)->delete();
        $this->actingAs($this->client());
    }

    public function test_un_avis_attend_la_validation_avant_d_etre_publie(): void
    {
        $this->get('/mes-commandes/1')->assertSee('Donner votre avis');
        $this->post('/mes-commandes/1/avis', [...self::AVIS, 'statut' => 'valide'])->assertSessionHas('succes');

        $this->assertDatabaseHas('avis', ['commande_id' => 1, 'note' => 4, 'statut' => 'en_attente']);
        $this->get('/')->assertDontSee(self::AVIS['commentaire']);
    }

    public function test_un_seul_avis_par_commande(): void
    {
        $this->post('/mes-commandes/1/avis', self::AVIS);

        $this->get('/mes-commandes/1')->assertDontSee('Donner votre avis')->assertSee(self::AVIS['commentaire']);
        $this->post('/mes-commandes/1/avis', self::AVIS)->assertForbidden();
        $this->assertSame(1, Avis::where('commande_id', 1)->count());
    }

    public function test_une_commande_non_terminee_ne_recoit_pas_d_avis(): void
    {
        $this->get('/mes-commandes/6')->assertOk()->assertDontSee('Donner votre avis');
        $this->post('/mes-commandes/6/avis', self::AVIS)->assertForbidden();
    }

    #[TestWith(['note', 0])]
    #[TestWith(['note', 6])]
    #[TestWith(['note', ''])]
    #[TestWith(['commentaire', 'Court'])]
    public function test_un_avis_incorrect_est_refuse(string $champ, mixed $valeur): void
    {
        $this->post('/mes-commandes/1/avis', [...self::AVIS, $champ => $valeur])->assertSessionHasErrors($champ);
        $this->assertDatabaseMissing('avis', ['commande_id' => 1]);
    }
}
