<?php

namespace Tests\Feature\Comptes;

use PHPUnit\Framework\Attributes\TestWith;
use Tests\ComptesDeTest;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use ComptesDeTest;

    public function test_l_espace_employe_refuse_les_visiteurs_et_les_clients(): void
    {
        $this->get('/espace-employe')->assertRedirect('/connexion');
        $this->actingAs($this->client())->get('/espace-employe')->assertForbidden();
    }

    #[TestWith(['employe'])]
    #[TestWith(['administrateur'])]
    public function test_l_espace_employe_accepte_l_equipe(string $compte): void
    {
        $this->actingAs($this->{$compte}())->get('/espace-employe')->assertOk();
    }
}
