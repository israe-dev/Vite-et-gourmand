<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use MongoDB\Collection;
use Tests\NettoieStatistiques;
use Tests\TestCase;

class StatistiquesTest extends TestCase
{
    use NettoieStatistiques;

    private function documents(): Collection
    {
        return DB::connection('mongodb')->getCollection('commandes_stats');
    }

    public function test_deux_reconstructions_donnent_le_meme_nombre(): void
    {
        $this->artisan('statistiques:reconstruire')->expectsOutput('12 commandes copiées dans MongoDB.')->assertSuccessful();
        $premiere = $this->documents()->find([], ['projection' => ['_id' => 0], 'sort' => ['commande_id' => 1]])->toArray();

        $this->artisan('statistiques:reconstruire')->assertSuccessful();
        $seconde = $this->documents()->find([], ['projection' => ['_id' => 0], 'sort' => ['commande_id' => 1]])->toArray();

        $this->assertCount(12, $seconde);
        $this->assertEquals($premiere, $seconde);
    }

    public function test_la_reconstruction_n_ecrit_pas_dans_mysql(): void
    {
        $ecritures = [];
        DB::connection()->listen(function ($requete) use (&$ecritures) {
            if ($requete->connectionName === 'mysql_test' && ! str_starts_with(strtolower($requete->sql), 'select')) {
                $ecritures[] = $requete->sql;
            }
        });

        $this->artisan('statistiques:reconstruire')->assertSuccessful();

        $this->assertSame([], $ecritures);
    }

    public function test_un_document_sans_commande_est_retire(): void
    {
        $this->artisan('statistiques:reconstruire');
        $intrus = $this->documents()->findOne(['commande_id' => 1], ['projection' => ['_id' => 0]]);
        $this->documents()->insertOne([...$intrus, 'commande_id' => 999]);

        $this->artisan('statistiques:reconstruire');

        $this->assertSame(12, $this->documents()->countDocuments());
        $this->assertSame(0, $this->documents()->countDocuments(['commande_id' => 999]));
    }

    public function test_la_copie_ne_contient_aucune_donnee_personnelle(): void
    {
        $this->artisan('statistiques:reconstruire');

        $champs = array_keys((array) $this->documents()->findOne([], ['projection' => ['_id' => 0]]));
        $this->assertEqualsCanonicalizing(['commande_id', 'reference', 'menu_id', 'menu_titre', 'date_commande', 'nombre_personnes', 'ca_menu', 'statut'], $champs);
    }

    // Montant attendu du jeu de démonstration, hors livraison et hors commandes annulées.
    public function test_le_chiffre_d_affaires_est_le_meme_dans_les_deux_bases(): void
    {
        $this->artisan('statistiques:reconstruire');

        $total = $this->documents()->aggregate([
            ['$match' => ['statut' => ['$ne' => 'annulee']]],
            ['$group' => ['_id' => null, 'nombre' => ['$sum' => 1], 'ca' => ['$sum' => '$ca_menu']]],
        ])->toArray()[0];

        $this->assertSame(10, $total['nombre']);
        $this->assertSame('3194.40', (string) $total['ca']);
        $this->assertEquals(3194.40, DB::table('commandes')->where('statut', '!=', 'annulee')->sum('prix_menu'));
    }
}
