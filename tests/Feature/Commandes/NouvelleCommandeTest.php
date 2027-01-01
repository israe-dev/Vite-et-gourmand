<?php

namespace Tests\Feature\Commandes;

use App\Mail\ConfirmationCommande;
use App\Models\Commande;
use App\Models\Menu;
use App\Repositories\Contrats\StatistiqueRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\ComptesDeTest;
use Tests\FauxIgn;
use Tests\NettoieStatistiques;
use Tests\TestCase;

class NouvelleCommandeTest extends TestCase
{
    use ComptesDeTest;
    use FauxIgn;
    use NettoieStatistiques;

    protected function setUp(): void
    {
        parent::setUp();
        // Menu 5 : 21 €, 2 personnes au minimum, 3 jours de délai, 12 commandes possibles.
        $this->travelTo('2027-01-04 10:00:00');
        Mail::fake();
    }

    private function saisie(array $changements = []): array
    {
        return [
            'nombre_personnes' => 8,
            'date_prestation' => '2027-01-20',
            'heure_livraison' => '19:30',
            'adresse_livraison' => '60 avenue de Test',
            'code_postal_livraison' => '33700',
            'ville_livraison' => 'Mérignac',
            'cle' => (string) Str::uuid(),
            ...$changements,
        ];
    }

    private function commander(array $changements = []): TestResponse
    {
        return $this->actingAs($this->client())->post('/commander/5', $this->saisie($changements));
    }

    private function assertRienEnregistre(): void
    {
        $this->assertDatabaseCount('commandes', 12);
        $this->assertSame(12, Menu::find(5)->stock_commandes);
        $this->assertSame(0, DB::connection('mongodb')->getCollection('commandes_stats')->countDocuments());
        Mail::assertNothingSent();
    }

    public function test_le_formulaire_est_prerempli_avec_le_compte_et_le_menu(): void
    {
        $client = $this->client();

        $this->actingAs($client)->get('/commander/5')->assertOk()
            ->assertSee('Commander : Menu Jardin de Saison')
            ->assertSee($client->email)
            ->assertSee('value="'.$client->adresse.'"', false)
            ->assertSee('min="2027-01-07"', false);
    }

    public function test_le_prix_en_direct_et_le_recapitulatif_montrent_le_meme_detail(): void
    {
        $this->ignRepond();
        $detail = ["168,00\u{A0}€", 'Remise de 10 %', "16,80\u{A0}€", '9,40 km', "10,55\u{A0}€", "161,75\u{A0}€"];

        $this->actingAs($this->client())->post('/commander/5/prix', $this->saisie())
            ->assertOk()->assertSeeInOrder($detail)->assertDontSee('<html', false);
        $this->post('/commander/5/recapitulatif', $this->saisie())
            ->assertOk()->assertSeeInOrder($detail)->assertSee('name="cle"', false);

        $this->assertRienEnregistre();
    }

    public function test_le_lien_corriger_retrouve_la_saisie(): void
    {
        $this->ignRepond();
        $this->actingAs($this->client())->post('/commander/5/recapitulatif', $this->saisie());

        $this->get('/commander/5')->assertSee('value="60 avenue de Test"', false)->assertSee('value="19:30"', false);
    }

    public function test_une_commande_ecrit_mysql_le_suivi_le_stock_mongodb_et_l_e_mail(): void
    {
        $this->ignRepond();
        $reponse = $this->commander();
        $commande = Commande::latest('id')->first();

        $reponse->assertRedirect("/mes-commandes/{$commande->id}");
        $this->assertDatabaseHas('commandes', [
            'id' => $commande->id,
            'reference' => sprintf('VG-2027-%04d', $commande->id),
            'utilisateur_id' => 4,
            'menu_id' => 5,
            'statut' => 'en_attente',
            'distance_km' => 9.40,
            'prix_unitaire' => 21.00,
            'taux_remise' => 10,
            'prix_menu' => 151.20,
            'prix_livraison' => 10.55,
            'total' => 161.75,
        ]);
        $this->assertDatabaseHas('historique_statuts', ['commande_id' => $commande->id, 'statut' => 'en_attente', 'utilisateur_id' => 4]);
        // Une commande de 8 personnes retire une seule unité.
        $this->assertSame(11, Menu::find(5)->stock_commandes);

        $document = DB::connection('mongodb')->getCollection('commandes_stats')->findOne(['commande_id' => $commande->id]);
        $this->assertSame('151.20', (string) $document['ca_menu']);
        $this->assertSame('en_attente', $document['statut']);

        Mail::assertSent(ConfirmationCommande::class, fn ($mail) => $mail->hasTo($this->client()->email)
            && str_contains($mail->render(), "161,75\u{A0}€"));
    }

    public function test_un_faux_prix_un_faux_statut_et_un_faux_menu_sont_ignores(): void
    {
        $this->ignRepond();
        $this->commander([
            'prix_unitaire' => 1, 'prix_menu' => 1, 'prix_livraison' => 0, 'taux_remise' => 90, 'total' => 1,
            'distance_km' => 0, 'statut' => 'terminee', 'menu_id' => 4, 'utilisateur_id' => 6,
        ]);

        $commande = Commande::latest('id')->first();
        $this->assertSame([161.75, 5, 4, 'en_attente'], [(float) $commande->total, $commande->menu_id, $commande->utilisateur_id, $commande->statut->value]);
    }

    public function test_merignac_n_est_pas_au_tarif_de_bordeaux(): void
    {
        $this->ignRepond(commune: '33281', km: 9.85);
        $this->commander();

        $this->assertSame('10.81', Commande::latest('id')->first()->prix_livraison);
    }

    public function test_bordeaux_coute_5_euros_quel_que_soit_le_code_postal(): void
    {
        $this->ignRepond(commune: '33063');
        $this->commander(['code_postal_livraison' => '33800', 'ville_livraison' => 'Bordeaux']);

        $this->assertSame('5.00', Commande::latest('id')->first()->prix_livraison);
    }

    public function test_deux_envois_du_meme_recapitulatif_creent_une_seule_commande(): void
    {
        $this->ignRepond();
        $cle = (string) Str::uuid();
        $premiere = $this->commander(['cle' => $cle]);
        $seconde = $this->commander(['cle' => $cle]);

        $this->assertSame($premiere->headers->get('Location'), $seconde->headers->get('Location'));
        $this->assertDatabaseCount('commandes', 13);
        $this->assertSame(11, Menu::find(5)->stock_commandes);
        Mail::assertSentCount(1);
    }

    public function test_sans_la_cle_du_recapitulatif_rien_n_est_enregistre(): void
    {
        $this->ignRepond();
        $this->commander(['cle' => 'fausse'])->assertStatus(419);
        $this->assertRienEnregistre();
    }

    public function test_un_menu_epuise_pendant_la_saisie_est_refuse(): void
    {
        $this->ignRepond();
        Menu::whereKey(5)->update(['stock_commandes' => 0]);

        $this->commander()->assertRedirect('/commander/5')->assertSessionHas('erreur');
        $this->get('/commander/5')->assertRedirect('/menus/5');

        $this->assertDatabaseCount('commandes', 12);
        $this->assertSame(0, Menu::find(5)->stock_commandes);
        Mail::assertNothingSent();
    }

    #[TestWith(['date_prestation', '2027-01-06'])]
    #[TestWith(['date_prestation', '20/01/2027'])]
    #[TestWith(['nombre_personnes', 1])]
    #[TestWith(['nombre_personnes', 1001])]
    #[TestWith(['heure_livraison', '25:00'])]
    #[TestWith(['code_postal_livraison', '3370'])]
    #[TestWith(['adresse_livraison', ''])]
    #[TestWith(['ville_livraison', ['Mérignac']])]
    public function test_une_saisie_incorrecte_est_refusee(string $champ, mixed $valeur): void
    {
        $this->ignRepond();
        $this->commander([$champ => $valeur])->assertRedirect('/commander/5')->assertSessionHasErrors($champ);
        $this->assertRienEnregistre();
    }

    public function test_le_delai_du_menu_est_compris_et_explique_en_francais(): void
    {
        $this->ignRepond();
        $this->commander(['date_prestation' => '2027-01-06'])
            ->assertSessionHasErrors(['date_prestation' => 'Ce menu se commande au moins 3 jours à l\'avance : choisissez une date à partir du 7 janvier 2027.']);

        $this->commander(['date_prestation' => '2027-01-07'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('commandes', 13);
    }

    public function test_si_l_ign_est_en_panne_la_saisie_est_gardee_et_rien_n_est_enregistre(): void
    {
        $this->ignEnPanne();
        $this->commander()->assertRedirect('/commander/5');

        $this->get('/commander/5')->assertSee('Le calcul de la livraison est indisponible')->assertSee('value="60 avenue de Test"', false);
        $this->post('/commander/5/prix', $this->saisie())->assertOk()->assertSee('indisponible');
        $this->assertRienEnregistre();
    }

    public function test_si_mongodb_est_en_panne_la_commande_est_gardee(): void
    {
        $this->ignRepond();
        $journal = Log::spy();
        $this->mock(StatistiqueRepositoryInterface::class)->shouldReceive('enregistrer')->andThrow(new RuntimeException('panne'));

        $this->commander()->assertSessionHas('succes');

        $id = Commande::latest('id')->value('id');
        $this->assertDatabaseCount('commandes', 13);
        $journal->shouldHaveReceived('error')->with('Statistique non enregistrée', ['commande' => $id, 'erreur' => RuntimeException::class]);
        Mail::assertSentCount(1);
    }

    public function test_si_l_e_mail_echoue_la_commande_est_gardee(): void
    {
        $this->ignRepond();
        $journal = Log::spy();
        Mail::shouldReceive('to')->andThrow(new RuntimeException('panne'));

        $this->commander()->assertSessionHas('succes');

        $this->assertDatabaseCount('commandes', 13);
        $journal->shouldHaveReceived('error')->withArgs(fn ($message) => $message === 'E-mail de confirmation non envoyé');
    }

    public function test_un_menu_desactive_ne_peut_pas_etre_commande(): void
    {
        $this->actingAs($this->client())->get('/commander/7')->assertNotFound();
        $this->post('/commander/7', $this->saisie())->assertNotFound();
        $this->assertRienEnregistre();
    }

    public function test_un_visiteur_doit_se_connecter(): void
    {
        $this->get('/commander/5')->assertRedirect('/connexion');
        $this->post('/commander/5', $this->saisie())->assertRedirect('/connexion');
        $this->assertRienEnregistre();
    }

    public function test_un_employe_ne_commande_pas(): void
    {
        $this->actingAs($this->employe())->get('/commander/5')->assertForbidden();
        $this->post('/commander/5', $this->saisie())->assertForbidden();
        $this->assertRienEnregistre();
    }
}
