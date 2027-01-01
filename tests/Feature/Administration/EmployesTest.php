<?php

namespace Tests\Feature\Administration;

use App\Enums\RoleUtilisateur;
use App\Mail\CompteEmploye;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\ComptesDeTest;
use Tests\TestCase;

// Compte 2 : employé actif. Compte 3 : employé désactivé.
class EmployesTest extends TestCase
{
    use ComptesDeTest;

    private const EMAIL = 'nouveau.fictif@example.com';

    private const MOT_DE_PASSE = 'Fictif-2027!';

    private function creer(array $changements = [])
    {
        return $this->actingAs($this->administrateur())->post('/espace-admin/employes', [
            'email' => self::EMAIL,
            'password' => self::MOT_DE_PASSE,
            'password_confirmation' => self::MOT_DE_PASSE,
            ...$changements,
        ]);
    }

    public function test_l_employe_cree_recoit_un_e_mail_sans_mot_de_passe_et_peut_se_connecter(): void
    {
        Mail::fake();
        $this->creer()->assertRedirect('/espace-admin/employes');

        Mail::assertSent(CompteEmploye::class, fn (CompteEmploye $mail) => $mail->hasTo(self::EMAIL)
            && str_contains($mail->render(), 'administrateur')
            && ! str_contains($mail->render(), self::MOT_DE_PASSE));

        $this->post('/deconnexion');
        $this->post('/connexion', ['email' => self::EMAIL, 'password' => self::MOT_DE_PASSE])->assertRedirect('/espace-employe');
    }

    public function test_le_formulaire_modifie_ne_cree_jamais_un_administrateur(): void
    {
        Mail::fake();
        $this->creer(['role_id' => 1, 'role' => 'administrateur', 'actif' => 0]);

        $compte = Utilisateur::firstWhere('email', self::EMAIL);
        $this->assertTrue($compte->aRole(RoleUtilisateur::Employe));
        $this->assertTrue($compte->actif);
    }

    #[TestWith([['password' => 'faible', 'password_confirmation' => 'faible'], 'password'])]
    #[TestWith([['password_confirmation' => 'Autre-2027!'], 'password'])]
    #[TestWith([['email' => 'camille.client@example.com'], 'email'])]
    public function test_un_compte_incorrect_est_refuse(array $changements, string $champ): void
    {
        $this->creer($changements)->assertSessionHasErrors($champ);
        $this->assertDatabaseCount('utilisateurs', 6);
    }

    public function test_si_l_e_mail_echoue_le_compte_est_garde(): void
    {
        $journal = Log::spy();
        Mail::shouldReceive('to')->andThrow(new RuntimeException('Refus pour '.self::EMAIL));

        $this->creer()->assertSessionHas('succes');

        $id = Utilisateur::firstWhere('email', self::EMAIL)->id;
        $journal->shouldHaveReceived('error')->with('E-mail de compte employé non envoyé', ['utilisateur' => $id, 'erreur' => RuntimeException::class]);
    }

    public function test_desactiver_puis_reactiver_un_employe(): void
    {
        $this->actingAs($this->administrateur());

        $this->post('/espace-admin/employes/2/desactivation')->assertSessionHas('succes');
        $this->assertFalse($this->employe()->actif);

        $this->post('/espace-admin/employes/2/reactivation')->assertSessionHas('succes');
        $this->assertTrue($this->employe()->actif);
    }

    public function test_un_employe_desactive_pendant_sa_session_perd_l_acces(): void
    {
        $employe = $this->employe();
        $this->actingAs($employe)->get('/espace-employe/commandes')->assertOk();

        $employe->forceFill(['actif' => false])->save();

        $this->get('/espace-employe/commandes')->assertRedirect('/connexion');
        $this->assertGuest();
    }

    #[TestWith([1], 'administrateur')]
    #[TestWith([4], 'client')]
    #[TestWith([999], 'inconnu')]
    public function test_seul_un_compte_employe_peut_etre_desactive_ou_reactive(int $id): void
    {
        $this->actingAs($this->administrateur());

        $this->post("/espace-admin/employes/{$id}/desactivation")->assertNotFound();
        $this->post("/espace-admin/employes/{$id}/reactivation")->assertNotFound();

        $this->assertTrue($this->administrateur()->actif);
        $this->assertTrue($this->client()->actif);
    }
}
