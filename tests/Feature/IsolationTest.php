<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use MongoDB\BSON\Decimal128;
use MongoDB\BSON\UTCDateTime;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\NettoieStatistiques;
use Tests\TestCase;

class IsolationTest extends TestCase
{
    use NettoieStatistiques;

    public function test_les_serveurs_confirment_la_base_et_le_compte_de_test(): void
    {
        $sql = DB::selectOne('SELECT DATABASE() AS base, CURRENT_USER() AS compte');
        $this->assertSame('vite_gourmand_test', $sql->base);
        $this->assertSame('vg_test@%', $sql->compte);

        $mongo = DB::connection('mongodb')->getDatabase()->command(['dbStats' => 1])->toArray()[0];
        $this->assertSame('vite_gourmand_test', $mongo['db']);
    }

    // Lancé deux fois : le second passage échouerait si le premier laissait une trace.
    #[TestWith([1])]
    #[TestWith([2])]
    public function test_un_test_ne_laisse_aucune_trace(int $passage): void
    {
        $statistiques = DB::connection('mongodb')->getCollection('commandes_stats');

        $this->assertSame(0, $statistiques->countDocuments());
        $this->assertDatabaseMissing('themes', ['libelle' => 'Thème de test']);

        DB::table('themes')->insert(['libelle' => 'Thème de test']);
        $statistiques->insertOne([
            'commande_id' => 999,
            'reference' => 'TEST-0999',
            'menu_id' => 1,
            'menu_titre' => 'Menu de test',
            'date_commande' => new UTCDateTime,
            'nombre_personnes' => 2,
            'ca_menu' => new Decimal128('42.00'),
            'statut' => 'en_attente',
        ]);

        $this->assertDatabaseHas('themes', ['libelle' => 'Thème de test']);
        $this->assertSame(1, $statistiques->countDocuments());
    }

    public static function configurationsDangereuses(): array
    {
        $sql = 'database.connections.mysql_test.database';
        $base = 'database.connections.mongodb.database';
        $adresse = 'database.connections.mongodb.dsn';

        return [
            'vraie base SQL' => [$sql, 'vite_gourmand_ecf', 'base SQL'],
            'vraie base MongoDB' => [$base, 'vite_gourmand_ecf', 'base MongoDB'],
            'adresse Atlas' => [$adresse, 'mongodb+srv://exemple.invalid/', 'serveur MongoDB'],
            'serveur distant' => [$adresse, 'mongodb://exemple.invalid:27017', 'serveur MongoDB'],
            'serveur distant parmi des locaux' => [$adresse, 'mongodb://mongo:27017,exemple.invalid:27017', 'serveur MongoDB'],
            'nom local placé avant le @' => [$adresse, 'mongodb://localhost:x@exemple.invalid', 'serveur MongoDB'],
        ];
    }

    #[DataProvider('configurationsDangereuses')]
    public function test_le_garde_fou_refuse_une_configuration_dangereuse(string $cle, string $valeur, string $raison): void
    {
        config([$cle => $valeur]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($raison);
        $this->verifierIsolation($this->app);
    }

    public function test_le_garde_fou_refuse_un_autre_environnement(): void
    {
        $this->app['env'] = 'local';

        $this->expectExceptionMessage("l'environnement n'est pas testing");
        $this->verifierIsolation($this->app);
    }

    public function test_le_garde_fou_refuse_une_configuration_en_cache(): void
    {
        // Laravel note dans cet indicateur, au démarrage, s'il a lu le cache.
        $this->app->instance('config_loaded_from_cache', true);

        $this->expectExceptionMessage('la configuration est en cache');
        $this->verifierIsolation($this->app);
    }
}
