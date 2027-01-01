<?php

namespace Tests\Feature\Commandes;

use App\Enums\StatutCommande;
use App\Models\Commande;
use App\Models\Menu;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\ComptesDeTest;
use Tests\FauxIgn;
use Tests\NettoieStatistiques;
use Tests\TestCase;

// Commande 11 : en attente, client 5, menu 5, 2 personnes, 15 janvier 2027, Mérignac.
class SuiviCommandeTest extends TestCase
{
    use ComptesDeTest;
    use FauxIgn;
    use NettoieStatistiques;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-04 10:00:00');
    }

    private function proprietaire(): Utilisateur
    {
        return Utilisateur::findOrFail(5);
    }

    private function saisie(array $changements = []): array
    {
        return [
            'nombre_personnes' => 2,
            'date_prestation' => '2027-01-15',
            'heure_livraison' => '19:00',
            'adresse_livraison' => '8 avenue du Test',
            'code_postal_livraison' => '33700',
            'ville_livraison' => 'Mérignac',
            ...$changements,
        ];
    }

    private function statutMongo(): ?string
    {
        return DB::connection('mongodb')->getCollection('commandes_stats')->findOne(['commande_id' => 11])['statut'] ?? null;
    }

    public function test_un_client_voit_seulement_ses_commandes(): void
    {
        $this->actingAs($this->client())->get('/mes-commandes')->assertOk()
            ->assertSee('VG-2026-0001')->assertDontSee('VG-2026-0011');
    }

    #[TestWith(['get', '/mes-commandes/11'])]
    #[TestWith(['get', '/mes-commandes/11/modifier'])]
    #[TestWith(['put', '/mes-commandes/11'])]
    #[TestWith(['post', '/mes-commandes/11/prix'])]
    #[TestWith(['post', '/mes-commandes/11/annulation'])]
    #[TestWith(['post', '/mes-commandes/2/avis'])]
    public function test_la_commande_d_un_autre_client_est_refusee(string $methode, string $adresse): void
    {
        $avant = Commande::find(11)->getAttributes();
        $donnees = $this->saisie(['note' => 5, 'commentaire' => 'Un commentaire assez long.']);

        $this->actingAs($this->client())->call($methode, $adresse, $donnees)->assertForbidden();

        $this->assertSame($avant, Commande::find(11)->getAttributes());
    }

    public function test_le_detail_montre_le_suivi_date(): void
    {
        $this->actingAs($this->client())->get('/mes-commandes/1')->assertOk()
            ->assertSeeInOrder(["101,00\u{A0}€", 'En attente', "2 octobre 2026 à 10\u{A0}h\u{A0}15", 'Acceptée', 'En préparation', 'Terminée'])
            ->assertDontSee('Annuler la commande');
    }

    // L'adresse de démonstration n'existe pas : elle ne doit pas être redemandée à l'IGN.
    public function test_sans_changement_d_adresse_la_distance_est_gardee(): void
    {
        $this->ignEnPanne();
        // Le prix du menu a augmenté depuis : la commande garde son prix par personne.
        Menu::whereKey(5)->update(['prix_par_personne' => 30]);

        $this->actingAs($this->proprietaire())->put('/mes-commandes/11', $this->saisie(['nombre_personnes' => 8, 'heure_livraison' => '20:15']))
            ->assertRedirect('/mes-commandes/11')->assertSessionHas('succes');

        Http::assertNothingSent();
        $this->assertDatabaseHas('commandes', ['id' => 11, 'nombre_personnes' => 8, 'heure_livraison' => '20:15:00', 'prix_unitaire' => 21, 'distance_km' => 9.40, 'total' => 161.75]);
        $this->assertSame('en_attente', $this->statutMongo());
    }

    public function test_une_nouvelle_adresse_recalcule_la_livraison(): void
    {
        $this->ignRepond(commune: '33063');

        $this->actingAs($this->proprietaire())->put('/mes-commandes/11', $this->saisie(['adresse_livraison' => '1 place de Test', 'ville_livraison' => 'Bordeaux']));

        $this->assertDatabaseHas('commandes', ['id' => 11, 'distance_km' => 0, 'prix_livraison' => 5, 'total' => 47]);
    }

    public function test_le_menu_et_le_prix_ne_peuvent_pas_etre_changes(): void
    {
        $this->actingAs($this->proprietaire())->put('/mes-commandes/11', $this->saisie(['menu_id' => 4, 'prix_menu' => 1, 'statut' => 'terminee']));

        $this->assertDatabaseHas('commandes', ['id' => 11, 'menu_id' => 5, 'prix_menu' => 42, 'statut' => 'en_attente']);
    }

    public function test_une_nouvelle_date_respecte_le_delai_mais_la_date_d_origine_reste_possible(): void
    {
        $this->travelTo('2027-01-14 10:00:00');
        $this->actingAs($this->proprietaire());

        $this->put('/mes-commandes/11', $this->saisie(['date_prestation' => '2027-01-16']))->assertSessionHasErrors('date_prestation');
        $this->put('/mes-commandes/11', $this->saisie())->assertSessionHasNoErrors();
    }

    public function test_si_l_ign_est_en_panne_la_commande_n_est_pas_modifiee(): void
    {
        $this->ignEnPanne();
        $avant = Commande::find(11)->getAttributes();

        $this->actingAs($this->proprietaire())->from('/mes-commandes/11/modifier')
            ->put('/mes-commandes/11', $this->saisie(['adresse_livraison' => '1 place de Test']))
            ->assertRedirect('/mes-commandes/11/modifier')->assertSessionHas('erreur')->assertSessionHasInput('adresse_livraison', '1 place de Test');

        $this->assertSame($avant, Commande::find(11)->getAttributes());
    }

    public function test_une_annulation_remet_une_unite_et_garde_la_commande(): void
    {
        $this->actingAs($this->proprietaire())->post('/mes-commandes/11/annulation')->assertSessionHas('succes');

        $this->assertDatabaseHas('commandes', ['id' => 11, 'statut' => 'annulee', 'annulee_par' => 5]);
        $this->assertDatabaseHas('historique_statuts', ['commande_id' => 11, 'statut' => 'annulee', 'utilisateur_id' => 5]);
        $this->assertSame(13, Menu::find(5)->stock_commandes);
        $this->assertSame('annulee', $this->statutMongo());

        // Une seconde annulation ne remet pas une deuxième unité.
        $this->post('/mes-commandes/11/annulation')->assertForbidden();
        $this->assertSame(13, Menu::find(5)->stock_commandes);
    }

    public function test_une_commande_acceptee_ne_change_plus(): void
    {
        Commande::whereKey(11)->update(['statut' => StatutCommande::Acceptee]);
        $this->actingAs($this->proprietaire());

        $this->get('/mes-commandes/11')->assertOk()->assertDontSee('Modifier la commande');
        $this->put('/mes-commandes/11', $this->saisie(['nombre_personnes' => 8]))->assertForbidden();
        $this->post('/mes-commandes/11/annulation')->assertForbidden();
        $this->assertDatabaseHas('commandes', ['id' => 11, 'statut' => 'acceptee', 'nombre_personnes' => 2]);
    }
}
