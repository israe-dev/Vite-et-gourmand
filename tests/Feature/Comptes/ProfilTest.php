<?php

namespace Tests\Feature\Comptes;

use App\Enums\RoleUtilisateur;
use Tests\ComptesDeTest;
use Tests\TestCase;

class ProfilTest extends TestCase
{
    use ComptesDeTest;

    private function formulaire(array $changements = []): array
    {
        return [
            'nom' => 'Durand',
            'prenom' => 'Camille',
            'telephone' => '0600000004',
            'adresse' => '20 rue Imaginaire',
            'code_postal' => '33000',
            'ville' => 'Bordeaux',
            'email' => 'camille.client@example.com',
            ...$changements,
        ];
    }

    public function test_un_visiteur_est_envoye_vers_la_connexion(): void
    {
        $this->get('/mon-profil')->assertRedirect('/connexion');
    }

    public function test_un_client_modifie_son_adresse_mais_pas_son_role(): void
    {
        $this->actingAs($this->client())
            ->put('/mon-profil', $this->formulaire(['role_id' => 1, 'actif' => 0]))
            ->assertRedirect('/mon-profil');

        $client = $this->client();
        $this->assertSame('20 rue Imaginaire', $client->adresse);
        $this->assertTrue($client->aRole(RoleUtilisateur::Utilisateur));
        $this->assertTrue($client->actif);
    }

    public function test_changer_d_email_demande_le_mot_de_passe_actuel(): void
    {
        $nouveau = ['email' => 'camille.nouvelle@example.com'];
        $this->actingAs($this->client());

        $this->put('/mon-profil', $this->formulaire($nouveau))->assertSessionHasErrors('mot_de_passe_actuel');
        $this->put('/mon-profil', $this->formulaire([...$nouveau, 'mot_de_passe_actuel' => 'mauvais']))
            ->assertSessionHasErrors('mot_de_passe_actuel');
        $this->assertSame('camille.client@example.com', $this->client()->email);

        $this->put('/mon-profil', $this->formulaire([...$nouveau, 'mot_de_passe_actuel' => 'Client-Demo2026!']))
            ->assertSessionHasNoErrors();
        $this->assertSame('camille.nouvelle@example.com', $this->client()->email);
    }

    public function test_l_adresse_est_obligatoire_pour_un_client_et_facultative_pour_un_employe(): void
    {
        $sansAdresse = ['adresse' => '', 'code_postal' => '', 'ville' => ''];

        $this->actingAs($this->client())->put('/mon-profil', $this->formulaire($sansAdresse))
            ->assertSessionHasErrors(['adresse', 'code_postal', 'ville']);

        $this->actingAs($this->employe())
            ->put('/mon-profil', $this->formulaire([...$sansAdresse, 'email' => 'karim.employe@example.com']))
            ->assertSessionHasNoErrors();
    }
}
