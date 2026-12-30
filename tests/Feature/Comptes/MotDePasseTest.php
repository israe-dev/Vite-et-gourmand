<?php

namespace Tests\Feature\Comptes;

use App\Mail\LienMotDePasse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\ComptesDeTest;
use Tests\TestCase;

class MotDePasseTest extends TestCase
{
    use ComptesDeTest;

    private const EMAIL = 'camille.client@example.com';

    private const NOUVEAU = 'Nouveau-2026!';

    private function demanderUnLien(): string
    {
        Mail::fake();
        $this->post('/mot-de-passe-oublie', ['email' => self::EMAIL]);

        $lien = Mail::sent(LienMotDePasse::class)->first()->lien;
        parse_str(parse_url($lien, PHP_URL_QUERY), $parametres);

        return $parametres['token'];
    }

    private function choisir(string $jeton, string $motDePasse = self::NOUVEAU)
    {
        return $this->post('/nouveau-mot-de-passe', [
            'token' => $jeton,
            'email' => self::EMAIL,
            'password' => $motDePasse,
            'password_confirmation' => $motDePasse,
        ]);
    }

    public function test_le_lien_permet_de_changer_le_mot_de_passe_une_seule_fois(): void
    {
        $jeton = $this->demanderUnLien();
        $this->travel(14)->minutes();

        $this->choisir($jeton)->assertRedirect('/connexion');
        $this->assertTrue(Hash::check(self::NOUVEAU, $this->client()->password));

        $this->choisir($jeton, 'Autre-Essai-2026!')->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check(self::NOUVEAU, $this->client()->password));
    }

    public function test_le_lien_est_refuse_apres_15_minutes(): void
    {
        $jeton = $this->demanderUnLien();
        $this->travel(16)->minutes();

        $this->choisir($jeton)->assertSessionHasErrors('email');

        $this->assertFalse(Hash::check(self::NOUVEAU, $this->client()->password));
    }

    public function test_un_mot_de_passe_faible_est_refuse(): void
    {
        $this->choisir($this->demanderUnLien(), 'faible')->assertSessionHasErrors('password');
    }

    public function test_la_reponse_ne_dit_pas_si_l_adresse_est_connue(): void
    {
        Mail::fake();

        // Compte actif, compte désactivé, adresse inconnue.
        foreach ([self::EMAIL, 'lina.ancienne@example.com', 'inconnu@example.com'] as $email) {
            $this->from('/mot-de-passe-oublie')->post('/mot-de-passe-oublie', ['email' => $email])
                ->assertRedirect('/mot-de-passe-oublie')
                ->assertSessionHasNoErrors()
                ->assertSessionHas('succes', 'Si un compte existe pour cette adresse, un lien valable 15 minutes vient d\'être envoyé.');
        }

        Mail::assertSentCount(1);
    }

    public function test_le_lien_garde_le_domaine_du_site_et_le_jeton_est_hache_en_base(): void
    {
        Mail::fake();
        $this->post('http://pirate.invalid/mot-de-passe-oublie', ['email' => self::EMAIL]);

        $lien = Mail::sent(LienMotDePasse::class)->first()->lien;
        $this->assertStringStartsWith(config('app.url').'/nouveau-mot-de-passe?', $lien);

        $enBase = DB::table('password_reset_tokens')->where('email', self::EMAIL)->value('token');
        $this->assertStringNotContainsString($enBase, urldecode($lien));
    }

    public function test_un_changement_de_mot_de_passe_ferme_les_sessions_ouvertes(): void
    {
        $this->post('/connexion', ['email' => self::EMAIL, 'password' => 'Client-Demo2026!']);
        $this->get('/mon-profil')->assertOk();

        $this->client()->update(['password' => self::NOUVEAU]);
        // Force Laravel à relire le compte, comme le ferait une nouvelle requête.
        $this->app['auth']->forgetGuards();

        $this->get('/mon-profil')->assertRedirect('/connexion');
    }

    public function test_un_lien_incomplet_affiche_une_page_introuvable(): void
    {
        $this->get('/nouveau-mot-de-passe')->assertNotFound();
        $this->get('/nouveau-mot-de-passe?token[]=x&email[]=x')->assertNotFound();
    }
}
