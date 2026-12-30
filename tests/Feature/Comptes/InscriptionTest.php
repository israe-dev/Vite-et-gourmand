<?php

namespace Tests\Feature\Comptes;

use App\Enums\RoleUtilisateur;
use App\Mail\Bienvenue;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class InscriptionTest extends TestCase
{
    private const MOT_DE_PASSE = 'Fictif-2026!';

    private function formulaire(array $changements = []): array
    {
        return [
            'nom' => 'Fictif',
            'prenom' => 'Alix',
            'telephone' => '06 12 34 56 78',
            'adresse' => '1 rue Imaginaire',
            'code_postal' => '33000',
            'ville' => 'Bordeaux',
            'email' => 'alix.fictif@example.com',
            'password' => self::MOT_DE_PASSE,
            'password_confirmation' => self::MOT_DE_PASSE,
            ...$changements,
        ];
    }

    public function test_un_visiteur_cree_son_compte_et_recoit_l_email_de_bienvenue(): void
    {
        Mail::fake();

        $this->post('/inscription', $this->formulaire())->assertRedirect('/mon-profil');

        $utilisateur = Utilisateur::firstWhere('email', 'alix.fictif@example.com');
        $this->assertAuthenticatedAs($utilisateur);
        $this->assertTrue($utilisateur->aRole(RoleUtilisateur::Utilisateur));
        $this->assertTrue($utilisateur->actif);
        $this->assertSame('0612345678', $utilisateur->telephone);
        $this->assertTrue(Hash::check(self::MOT_DE_PASSE, $utilisateur->password));
        Mail::assertSent(Bienvenue::class, 'alix.fictif@example.com');
    }

    #[TestWith(['Court-1a!'], '9 caractères')]
    #[TestWith(['fictif-2026!'], 'sans majuscule')]
    #[TestWith(['FICTIF-2026!'], 'sans minuscule')]
    #[TestWith(['Fictif-abcd!'], 'sans chiffre')]
    #[TestWith(['Fictif20260'], 'sans caractère spécial')]
    public function test_un_mot_de_passe_faible_est_refuse(string $motDePasse): void
    {
        $this->post('/inscription', $this->formulaire([
            'password' => $motDePasse,
            'password_confirmation' => $motDePasse,
        ]))->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('utilisateurs', ['email' => 'alix.fictif@example.com']);
    }

    public function test_le_role_et_l_etat_envoyes_par_le_navigateur_sont_ignores(): void
    {
        Mail::fake();

        $this->post('/inscription', $this->formulaire(['role_id' => 1, 'actif' => 0]));

        $utilisateur = Utilisateur::firstWhere('email', 'alix.fictif@example.com');
        $this->assertTrue($utilisateur->aRole(RoleUtilisateur::Utilisateur));
        $this->assertTrue($utilisateur->actif);
    }

    public function test_une_adresse_deja_utilisee_est_refusee(): void
    {
        $this->post('/inscription', $this->formulaire(['email' => 'camille.client@example.com']))
            ->assertSessionHasErrors('email');
    }

    public function test_une_panne_d_email_garde_le_compte_et_n_ecrit_pas_l_adresse_dans_les_journaux(): void
    {
        Mail::shouldReceive('to->send')->andThrow(new RuntimeException('Refus pour alix.fictif@example.com'));
        Log::shouldReceive('error')->once()->withArgs(
            fn (string $message, array $contexte) => ! str_contains($message.json_encode($contexte), 'alix.fictif')
        );

        $this->post('/inscription', $this->formulaire())->assertRedirect('/mon-profil');

        $this->assertDatabaseHas('utilisateurs', ['email' => 'alix.fictif@example.com']);
    }

    public function test_un_tableau_a_la_place_d_un_texte_est_refuse_sans_erreur_500(): void
    {
        $this->from('/inscription')->followingRedirects()
            ->post('/inscription', $this->formulaire(['nom' => ['x'], 'telephone' => ['x'], 'email' => ['x']]))
            ->assertOk()
            ->assertSee('Créer un compte');
    }

    public function test_les_erreurs_sont_reliees_aux_champs(): void
    {
        $this->from('/inscription')->followingRedirects()
            ->post('/inscription', $this->formulaire(['nom' => '']))
            ->assertSee('aria-describedby="nom-erreur"', false)
            ->assertSee('Le champ nom est obligatoire.')
            ->assertDontSee(self::MOT_DE_PASSE);
    }
}
