<?php

namespace Tests\Feature\Employe;

use App\Models\Avis;
use Tests\ComptesDeTest;
use Tests\TestCase;

// Avis 4 : en attente. Avis 1 : déjà validé.
class ModerationAvisTest extends TestCase
{
    use ComptesDeTest;

    private const TEXTE = 'Équipe à l\'écoute, je recommande.';

    public function test_un_avis_valide_apparait_sur_l_accueil(): void
    {
        $this->travelTo('2027-01-04 10:00:00');
        $this->actingAs($this->employe());
        $this->get('/espace-employe/avis')->assertOk()->assertSee(self::TEXTE)->assertDontSee('Contenu hors sujet');
        $this->get('/')->assertDontSee(self::TEXTE);

        $this->post('/espace-employe/avis/4/validation')->assertSessionHas('succes');

        $this->assertDatabaseHas('avis', ['id' => 4, 'statut' => 'valide', 'modere_par' => 2, 'modere_le' => '2027-01-04 10:00:00']);
        $this->get('/')->assertSee(self::TEXTE);
        $this->get('/espace-employe/avis')->assertDontSee(self::TEXTE);
    }

    public function test_un_avis_refuse_reste_invisible(): void
    {
        $this->actingAs($this->administrateur())->post('/espace-employe/avis/4/refus')->assertSessionHas('succes');

        $this->assertDatabaseHas('avis', ['id' => 4, 'statut' => 'refuse', 'modere_par' => 1]);
        $this->get('/')->assertDontSee(self::TEXTE);
    }

    public function test_un_avis_deja_traite_ne_change_plus(): void
    {
        $avant = Avis::find(1)->getAttributes();

        $this->actingAs($this->employe())->post('/espace-employe/avis/1/refus')->assertSessionHas('erreur');

        $this->assertSame($avant, Avis::find(1)->getAttributes());
    }
}
