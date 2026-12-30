<?php

namespace Tests\Feature;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\ComptesDeTest;
use Tests\TestCase;

class SecuriteTest extends TestCase
{
    use ComptesDeTest;

    private function verifierEnTetes(TestResponse $reponse): void
    {
        $csp = $reponse->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("img-src 'self' data:", $csp);
        $this->assertStringNotContainsString('unsafe-inline', $csp);

        $reponse->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'same-origin');
    }

    public function test_une_page_publique_et_une_page_privee_ont_les_en_tetes(): void
    {
        $this->verifierEnTetes($this->get('/')->assertOk());
        $this->verifierEnTetes($this->actingAs($this->client())->get('/mon-profil')->assertOk());
    }

    public function test_les_pages_403_et_404(): void
    {
        $this->verifierEnTetes($this->get('/page-inconnue')->assertNotFound()->assertSee('Page introuvable'));
        $this->verifierEnTetes($this->actingAs($this->client())->get('/espace-employe')
            ->assertForbidden()->assertSee('Accès refusé'));
    }

    public function test_un_formulaire_sans_jeton_csrf_affiche_la_page_419(): void
    {
        // Laravel coupe ce contrôle pendant les tests : on le remet en marche.
        $this->app->bind(ValidateCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends ValidateCsrfToken
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });

        $this->verifierEnTetes($this->post('/connexion')->assertStatus(419)->assertSee('Page expirée'));
    }

    public function test_trop_de_demandes_affiche_la_page_429(): void
    {
        for ($demande = 1; $demande <= 10; $demande++) {
            $this->post('/inscription')->assertRedirect();
        }

        $this->verifierEnTetes($this->post('/inscription')->assertTooManyRequests()->assertSee('Trop de demandes'));
    }

    public function test_une_erreur_500_ne_montre_aucun_detail_et_n_ecrit_pas_les_donnees_dans_les_journaux(): void
    {
        config(['app.debug' => false]);
        Route::get('/panne', fn () => DB::select('SELECT * FROM table_absente WHERE email = ?', ['secret@example.com']));
        Log::shouldReceive('error')->once()->withArgs(
            fn (string $message, array $contexte) => ! str_contains($message.json_encode($contexte), 'secret@')
        );

        $reponse = $this->get('/panne')->assertInternalServerError()
            ->assertSee('Une erreur est survenue')
            ->assertDontSee('table_absente');

        $this->verifierEnTetes($reponse);
    }
}
