<?php

namespace Tests\Feature\Comptes;

use Tests\ComptesDeTest;
use Tests\TestCase;

class ConnexionTest extends TestCase
{
    use ComptesDeTest;

    // Mots de passe de démonstration, publics dans le README.
    private const CLIENT = ['email' => 'camille.client@example.com', 'password' => 'Client-Demo2026!'];

    private const EMPLOYE = ['email' => 'karim.employe@example.com', 'password' => 'Employe-Demo2026!'];

    private const DESACTIVE = ['email' => 'lina.ancienne@example.com', 'password' => 'Employe-Demo2026!'];

    private const REFUS = 'E-mail ou mot de passe incorrect.';

    public function test_un_client_se_connecte_et_sa_session_est_renouvelee(): void
    {
        $this->get('/connexion');
        $avant = session()->getId();

        $this->post('/connexion', self::CLIENT)->assertRedirect('/mon-profil');

        $this->assertAuthenticatedAs($this->client());
        $this->assertNotSame($avant, session()->getId());
    }

    public function test_un_employe_arrive_dans_son_espace(): void
    {
        $this->post('/connexion', self::EMPLOYE)->assertRedirect('/espace-employe');
    }

    public function test_le_refus_est_identique_dans_tous_les_cas(): void
    {
        $refus = [
            ['email' => 'inconnu@example.com', 'password' => 'Client-Demo2026!'],
            [...self::CLIENT, 'password' => 'mauvais'],
            self::DESACTIVE,
        ];

        foreach ($refus as $identifiants) {
            $this->post('/connexion', $identifiants)->assertSessionHasErrors(['email' => self::REFUS]);
            $this->assertGuest();
        }
    }

    public function test_le_sixieme_essai_est_bloque_puis_autorise_apres_l_attente(): void
    {
        for ($essai = 1; $essai <= 5; $essai++) {
            $this->post('/connexion', [...self::CLIENT, 'password' => 'mauvais'])
                ->assertSessionHasErrors(['email' => self::REFUS]);
        }

        // Même avec le bon mot de passe, et même en changeant les majuscules de l'adresse.
        $this->post('/connexion', [...self::CLIENT, 'email' => 'Camille.Client@example.com']);
        $this->assertStringContainsString('Trop d\'essais', session('errors')->first('email'));
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/connexion', self::CLIENT);
        $this->assertAuthenticated();
    }

    public function test_un_compte_desactive_perd_l_acces_meme_deja_connecte(): void
    {
        $client = $this->client();
        $this->actingAs($client)->get('/mon-profil')->assertOk();

        $client->actif = false;
        $client->save();

        $this->get('/mon-profil')->assertRedirect('/connexion');
        $this->assertGuest();
    }

    public function test_la_deconnexion_detruit_la_session(): void
    {
        $this->actingAs($this->client())->withSession(['trace' => 'ancienne session']);

        $this->post('/deconnexion')->assertRedirect('/')->assertSessionMissing('trace');

        $this->assertGuest();
    }
}
