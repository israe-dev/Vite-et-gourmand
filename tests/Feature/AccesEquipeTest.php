<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\ComptesDeTest;
use Tests\TestCase;

// La liste des adresses vient des routes : une nouvelle page privée est testée sans rien ajouter ici.
class AccesEquipeTest extends TestCase
{
    use ComptesDeTest;

    // Numéros existants : commande 11, menu 4, photo 5 du menu 4, plat 4, avis 4.
    private const NUMEROS = ['{commande}' => '11', '{id}' => '4', '{photo}' => '5'];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('public');
    }

    private function routes(string $prefixe): array
    {
        $routes = [];

        foreach (Route::getRoutes() as $route) {
            if (str_starts_with($route->uri(), $prefixe)) {
                $routes[] = [$route->methods()[0], '/'.strtr($route->uri(), self::NUMEROS)];
            }
        }

        return $routes;
    }

    public function test_toutes_les_routes_de_l_equipe_sont_trouvees(): void
    {
        $this->assertCount(31, $this->routes('espace-employe'));
        $this->assertCount(7, $this->routes('espace-admin'));
    }

    public function test_un_visiteur_est_toujours_envoye_vers_la_connexion(): void
    {
        foreach ($this->routes('espace-') as [$methode, $adresse]) {
            $this->call($methode, $adresse)->assertRedirect('/connexion');
        }
    }

    public function test_un_client_est_toujours_refuse(): void
    {
        $this->actingAs($this->client());

        foreach ($this->routes('espace-') as [$methode, $adresse]) {
            $this->assertSame(403, $this->call($methode, $adresse)->status(), "{$methode} {$adresse}");
        }
    }

    public function test_un_employe_est_refuse_sur_les_comptes_et_les_statistiques(): void
    {
        $this->actingAs($this->employe())->get('/espace-employe')->assertDontSee('Statistiques')->assertDontSee('Administration');

        foreach ($this->routes('espace-admin') as [$methode, $adresse]) {
            $this->assertSame(403, $this->call($methode, $adresse)->status(), "{$methode} {$adresse}");
        }
    }

    public function test_un_employe_ouvre_toutes_les_pages_de_son_espace(): void
    {
        $this->actingAs($this->employe());
        $this->assertPagesOuvertes('espace-employe');
    }

    public function test_l_administrateur_ouvre_toutes_les_pages(): void
    {
        $this->actingAs($this->administrateur());
        $this->assertPagesOuvertes('espace-');
    }

    // Une demande vide est refusée par la validation (302), jamais par le rôle (403).
    public function test_l_administrateur_peut_envoyer_les_formulaires_de_l_employe(): void
    {
        $this->actingAs($this->administrateur());

        foreach ($this->routes('espace-employe') as [$methode, $adresse]) {
            if ($methode !== 'GET') {
                $this->assertContains($this->call($methode, $adresse)->status(), [302, 404], "{$methode} {$adresse}");
            }
        }
    }

    public function test_les_formulaires_de_l_equipe_ont_une_limite(): void
    {
        $this->actingAs($this->employe());

        for ($demande = 1; $demande <= 60; $demande++) {
            $this->post('/espace-employe/plats')->assertRedirect();
        }

        $this->post('/espace-employe/plats')->assertTooManyRequests();
    }

    private function assertPagesOuvertes(string $prefixe): void
    {
        foreach ($this->routes($prefixe) as [$methode, $adresse]) {
            if ($methode === 'GET') {
                $this->assertSame(200, $this->get($adresse)->status(), $adresse);
            }
        }
    }
}
