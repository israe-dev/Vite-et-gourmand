<?php

namespace Tests\Feature\Employe;

use App\Enums\ModeContact;
use App\Enums\StatutCommande;
use App\Mail\CommandeTerminee;
use App\Models\Commande;
use App\Models\Menu;
use App\Repositories\Contrats\StatistiqueRepositoryInterface;
use App\Services\CommandeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\ComptesDeTest;
use Tests\NettoieStatistiques;
use Tests\TestCase;

// Commande 11 : en attente, client 5, menu 5 (stock 12), sans matériel prêté.
class StatutsTest extends TestCase
{
    use ComptesDeTest;
    use NettoieStatistiques;

    private const ANNULATION = ['motif' => 'Client joint : événement reporté.', 'mode_contact' => 'gsm'];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->actingAs($this->employe());
    }

    private function mettreAuStatut(string $statut): void
    {
        Commande::whereKey(11)->update(['statut' => $statut]);
    }

    private function passerA(string $statut)
    {
        return $this->post('/espace-employe/commandes/11/statut', ['nouveau_statut' => $statut]);
    }

    private function statutEnBase(): string
    {
        return Commande::find(11)->statut->value;
    }

    public static function passages(): array
    {
        $permis = [
            'en_attente' => 'acceptee',
            'acceptee' => 'en_preparation',
            'en_preparation' => 'en_cours_livraison',
            'en_cours_livraison' => 'livree',
            'livree' => 'terminee',
            'attente_retour_materiel' => 'terminee',
            'terminee' => null,
            'annulee' => null,
        ];
        $cas = [];

        foreach ($permis as $depart => $suivant) {
            foreach (StatutCommande::cases() as $arrivee) {
                $cas["{$depart} vers {$arrivee->value}"] = [$depart, $arrivee->value, $arrivee->value === $suivant];
            }
        }

        return $cas;
    }

    // Les 64 combinaisons : 6 sont permises sans matériel, toutes les autres sont refusées.
    #[DataProvider('passages')]
    public function test_seule_l_etape_suivante_est_acceptee(string $depart, string $arrivee, bool $permis): void
    {
        $this->mettreAuStatut($depart);
        $avant = DB::table('historique_statuts')->where('commande_id', 11)->count();

        $this->passerA($arrivee)->assertRedirect('/espace-employe/commandes/11')->assertSessionHas($permis ? 'succes' : 'erreur');

        $this->assertSame($permis ? $arrivee : $depart, $this->statutEnBase());
        $this->assertSame($avant + ($permis ? 1 : 0), DB::table('historique_statuts')->where('commande_id', 11)->count());
    }

    public function test_un_changement_ecrit_l_auteur_et_met_a_jour_mongodb(): void
    {
        $this->passerA('acceptee');

        $this->assertDatabaseHas('historique_statuts', ['commande_id' => 11, 'statut' => 'acceptee', 'utilisateur_id' => 2]);
        $document = DB::connection('mongodb')->getCollection('commandes_stats')->findOne(['commande_id' => 11]);
        $this->assertSame('acceptee', $document['statut']);
        $this->get('/espace-employe/commandes/11')->assertSee('par Karim');
    }

    // Le second clic demande encore « acceptée » : il ne fait pas avancer la commande une deuxième fois.
    public function test_un_double_clic_ne_saute_pas_une_etape(): void
    {
        $this->passerA('acceptee')->assertSessionHas('succes');
        $this->passerA('acceptee')->assertSessionHas('erreur');

        $this->assertSame('acceptee', $this->statutEnBase());
    }

    #[TestWith([''])]
    #[TestWith(['inconnu'])]
    public function test_un_statut_qui_n_existe_pas_est_refuse(string $statut): void
    {
        $this->passerA($statut)->assertSessionHasErrors('nouveau_statut');
        $this->assertSame('en_attente', $this->statutEnBase());
    }

    #[TestWith(['en_attente'])]
    #[TestWith(['acceptee'])]
    #[TestWith(['en_preparation'])]
    public function test_une_annulation_remet_une_seule_unite_de_stock(string $statut): void
    {
        $this->mettreAuStatut($statut);

        $this->post('/espace-employe/commandes/11/annulation', self::ANNULATION)->assertSessionHas('succes');
        $this->post('/espace-employe/commandes/11/annulation', self::ANNULATION)->assertSessionHas('erreur');

        $this->assertSame(13, Menu::find(5)->stock_commandes);
        $this->assertDatabaseHas('commandes', ['id' => 11, 'statut' => 'annulee', 'annulee_par' => 2, 'motif_annulation' => self::ANNULATION['motif'], 'mode_contact_annulation' => 'gsm']);
        $this->assertDatabaseHas('historique_statuts', ['commande_id' => 11, 'statut' => 'annulee', 'utilisateur_id' => 2]);
        $this->assertSame('annulee', DB::connection('mongodb')->getCollection('commandes_stats')->findOne(['commande_id' => 11])['statut']);
    }

    #[TestWith(['en_cours_livraison'])]
    #[TestWith(['livree'])]
    #[TestWith(['attente_retour_materiel'])]
    #[TestWith(['terminee'])]
    public function test_une_commande_partie_ne_peut_plus_etre_annulee(string $statut): void
    {
        $this->mettreAuStatut($statut);

        $this->post('/espace-employe/commandes/11/annulation', self::ANNULATION)->assertSessionHas('erreur');

        $this->assertSame($statut, $this->statutEnBase());
        $this->assertSame(12, Menu::find(5)->stock_commandes);
    }

    #[TestWith(['motif', ''])]
    #[TestWith(['mode_contact', ''])]
    #[TestWith(['mode_contact', 'courrier'])]
    public function test_une_annulation_incomplete_est_refusee(string $champ, string $valeur): void
    {
        $this->post('/espace-employe/commandes/11/annulation', [...self::ANNULATION, $champ => $valeur])->assertSessionHasErrors($champ);

        $this->assertSame('en_attente', $this->statutEnBase());
        $this->assertSame(12, Menu::find(5)->stock_commandes);
    }

    public function test_le_client_lit_le_motif_de_l_annulation(): void
    {
        $commande = Commande::find(11);
        app(CommandeService::class)->annulerParEquipe($commande, $this->employe(), self::ANNULATION['motif'], ModeContact::Gsm);

        $this->actingAs($commande->utilisateur)->get('/mes-commandes/11')->assertSee(self::ANNULATION['motif']);
    }

    public function test_l_equipe_voit_comment_le_client_a_ete_contacte(): void
    {
        $this->post('/espace-employe/commandes/11/annulation', self::ANNULATION);

        $this->get('/espace-employe/commandes/11')->assertSee('Appel GSM')->assertDontSee('Annuler cette commande');
    }

    public function test_une_commande_terminee_invite_a_donner_un_avis(): void
    {
        $this->mettreAuStatut('livree');
        $this->passerA('terminee');

        Mail::assertSentCount(1);
        Mail::assertSent(CommandeTerminee::class, fn ($mail) => $mail->hasTo(Commande::find(11)->utilisateur->email)
            && str_contains($mail->render(), config('app.url').'/mes-commandes/11')
            && str_contains($mail->render(), 'Connectez-vous'));
    }

    public function test_si_mongodb_est_en_panne_le_changement_est_garde(): void
    {
        $journal = Log::spy();
        $this->mock(StatistiqueRepositoryInterface::class)->shouldReceive('enregistrer')->andThrow(new RuntimeException('panne'));

        $this->passerA('acceptee')->assertSessionHas('succes');

        $this->assertSame('acceptee', $this->statutEnBase());
        $journal->shouldHaveReceived('error')->with('Statistique non enregistrée', ['commande' => 11, 'erreur' => RuntimeException::class]);
    }

    public function test_si_l_e_mail_echoue_le_changement_est_garde(): void
    {
        $this->mettreAuStatut('livree');
        $journal = Log::spy();
        Mail::shouldReceive('to')->andThrow(new RuntimeException('Refus pour '.Commande::find(11)->utilisateur->email));

        $this->passerA('terminee')->assertSessionHas('succes');

        $this->assertSame('terminee', $this->statutEnBase());
        // Seulement le numéro et le type d'erreur : l'adresse du client n'est pas écrite.
        $journal->shouldHaveReceived('error')->with('E-mail de commande terminée non envoyé', ['commande' => 11, 'erreur' => RuntimeException::class]);
    }

    #[TestWith(['statut=en_attente', ['VG-2026-0011'], ['VG-2026-0010']])]
    #[TestWith(['client=camille', ['VG-2026-0001', 'VG-2026-0012'], ['VG-2026-0011']])]
    #[TestWith(['client=Camille+Durand', ['VG-2026-0001'], ['VG-2026-0011']])]
    #[TestWith(['client=Durand+Camille', ['VG-2026-0001'], ['VG-2026-0011']])]
    #[TestWith(['client=camille.client%40example.com&statut=annulee', ['VG-2026-0012'], ['VG-2026-0005', 'VG-2026-0001']])]
    #[TestWith(['client=%25', [], ['VG-2026-0001']])]
    public function test_les_filtres_par_statut_et_par_client(string $filtres, array $visibles, array $absents): void
    {
        $page = $this->get('/espace-employe/commandes?'.$filtres)->assertOk();

        array_map($page->assertSee(...), $visibles);
        array_map($page->assertDontSee(...), $absents);
    }
}
