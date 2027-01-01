<?php

namespace Tests\Feature\Administration;

use App\Models\Commande;
use App\Repositories\Contrats\StatistiqueRepositoryInterface;
use App\Services\StatistiqueService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\ComptesDeTest;
use Tests\NettoieStatistiques;
use Tests\TestCase;

class PageStatistiquesTest extends TestCase
{
    use ComptesDeTest;
    use NettoieStatistiques;

    protected function setUp(): void
    {
        parent::setUp();
        app(StatistiqueService::class)->reconstruire();
        $this->actingAs($this->administrateur());
    }

    // Nombre de commandes et montant en centimes, calculés à la main avec 02_donnees.sql.
    public static function filtres(): array
    {
        return [
            'tout' => ['', 10, 319440],
            'menu 4, sans la commande annulée' => ['menu=4', 2, 31200],
            'octobre 2026' => ['debut=2026-10-01&fin=2026-10-31', 3, 125970],
            'un seul jour, compris' => ['debut=2026-10-12&fin=2026-10-12', 1, 15120],
            'menu et période' => ['menu=5&debut=2026-12-01', 1, 4200],
            'jusqu\'au 2 octobre' => ['fin=2026-10-02', 1, 9600],
            'menu inconnu' => ['menu=999', 0, 0],
        ];
    }

    #[DataProvider('filtres')]
    public function test_les_filtres_donnent_les_memes_chiffres_avec_et_sans_javascript(string $filtres, int $nombre, int $ca): void
    {
        foreach (['/espace-admin/statistiques?', '/espace-admin/statistiques/filtrer?'] as $adresse) {
            $resultat = $this->get($adresse.$filtres)->assertOk()->viewData('resultat');
            $this->assertSame([$nombre, $ca], [$resultat['nombre'], $resultat['ca']]);
        }
    }

    public function test_le_tableau_montre_les_totaux_et_le_fragment_n_est_pas_une_page(): void
    {
        $this->get('/espace-admin/statistiques')->assertSee("3\u{A0}194,40\u{A0}€")->assertSee('data-nombre="2" data-ca="1912.5"', false)
            ->assertSee('aria-live="polite"', false);
        $this->get('/espace-admin/statistiques/filtrer')->assertSee("3\u{A0}194,40\u{A0}€")->assertDontSee('<html', false);
    }

    // 2 octobre à 0 h 30 à Paris = 1er octobre à 22 h 30 en temps universel.
    public function test_la_periode_suit_l_heure_de_paris(): void
    {
        Commande::whereKey(1)->update(['created_at' => '2026-10-02 00:30:00']);
        app(StatistiqueService::class)->reconstruire();

        $this->assertSame(1, $this->get('/espace-admin/statistiques?debut=2026-10-02&fin=2026-10-02')->viewData('resultat')['nombre']);
        $this->assertSame(0, $this->get('/espace-admin/statistiques?fin=2026-10-01')->viewData('resultat')['nombre']);
    }

    public function test_un_menu_renomme_reste_sur_une_seule_ligne(): void
    {
        DB::connection('mongodb')->getCollection('commandes_stats')->updateOne(['commande_id' => 10], ['$set' => ['menu_titre' => 'Nouveau titre']]);

        $lignes = $this->get('/espace-admin/statistiques?menu=4')->viewData('resultat')['lignes'];
        $this->assertSame([['titre' => 'Nouveau titre', 'nombre' => 2, 'ca' => 31200]], $lignes);
    }

    public function test_les_chiffres_ne_viennent_pas_de_mysql(): void
    {
        $requetes = [];
        DB::listen(function ($requete) use (&$requetes) {
            if ($requete->connectionName === 'mysql_test') {
                $requetes[] = $requete->sql;
            }
        });

        $this->get('/espace-admin/statistiques')->assertOk();

        $this->assertSame([], array_filter($requetes, fn ($sql) => str_contains($sql, 'commandes') || str_contains($sql, 'menus')));
    }

    public function test_des_dates_incorrectes_sont_refusees(): void
    {
        $this->get('/espace-admin/statistiques?debut=2026-12-31&fin=2026-01-01')->assertRedirect('/espace-admin/statistiques')->assertSessionHasErrors('fin');
        $this->getJson('/espace-admin/statistiques/filtrer?debut=hier')->assertUnprocessable();
    }

    public function test_si_mongodb_est_en_panne_un_message_remplace_le_tableau(): void
    {
        $journal = Log::spy();
        $this->mock(StatistiqueRepositoryInterface::class)->shouldReceive('parMenu')->andThrow(new RuntimeException('mongodb://secret'));

        $this->get('/espace-admin/statistiques')->assertOk()->assertSee('Les statistiques sont indisponibles')->assertDontSee('mongodb://');
        $this->get('/espace-admin/employes')->assertOk();
        $this->get('/')->assertOk();

        $journal->shouldHaveReceived('error')->with('Statistiques indisponibles', ['erreur' => RuntimeException::class]);
    }
}
