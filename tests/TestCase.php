<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    // Chaque test est annulé à la fin : la base de test garde ses données de départ.
    use DatabaseTransactions;

    private const BASE_DE_TEST = 'vite_gourmand_test';

    private const SERVEURS_MONGO = ['mongo', '127.0.0.1', 'localhost'];

    // Laravel appelle cette méthode avant d'ouvrir la transaction : aucune base n'est encore jointe.
    public function createApplication()
    {
        $app = parent::createApplication();
        $this->verifierIsolation($app);

        return $app;
    }

    protected function verifierIsolation(Application $app): void
    {
        $config = $app['config'];
        $connexionSql = $config->get('database.default');

        $refus = match (true) {
            $app->configurationIsCached() => 'la configuration est en cache, phpunit.xml serait ignoré',
            ! $app->environment('testing') => "l'environnement n'est pas testing",
            $config->get("database.connections.{$connexionSql}.database") !== self::BASE_DE_TEST => "la base SQL n'est pas celle de test",
            $config->get('database.connections.mongodb.database') !== self::BASE_DE_TEST => "la base MongoDB n'est pas celle de test",
            ! $this->serveurMongoLocal((string) $config->get('database.connections.mongodb.dsn')) => "le serveur MongoDB n'est pas local",
            default => null,
        };

        // L'adresse MongoDB n'est jamais affichée : elle peut contenir un mot de passe.
        if ($refus !== null) {
            throw new RuntimeException("Tests bloqués : {$refus}.");
        }
    }

    // Une adresse mongodb:// peut lister plusieurs serveurs : tous doivent être locaux.
    private function serveurMongoLocal(string $adresse): bool
    {
        if (! preg_match('#^mongodb://(?:[^@/]*@)?([^/?@]+)(?:[/?][^@]*)?$#', $adresse, $morceaux)) {
            return false;
        }

        foreach (explode(',', $morceaux[1]) as $serveur) {
            if (! in_array(explode(':', $serveur)[0], self::SERVEURS_MONGO, true)) {
                return false;
            }
        }

        return true;
    }
}
