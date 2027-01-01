<?php

namespace Tests\Feature;

use App\Models\Horaire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\ComptesDeTest;
use Tests\TestCase;

class GabaritTest extends TestCase
{
    use ComptesDeTest;

    public function test_le_pied_de_page_affiche_les_horaires_de_la_base(): void
    {
        Horaire::where('jour', 2)->update(['heure_ouverture' => '10:15:00']);

        $this->get('/')->assertSeeInOrder(['Lundi', 'Fermé', 'Mardi', '10 h 15 à 18 h 00', 'Dimanche'])
            ->assertSee('123 Cours de la Marne');
    }

    public function test_le_menu_d_un_visiteur_puis_d_un_client(): void
    {
        $this->get('/')->assertSee('Connexion')->assertDontSee('Déconnexion');
        $this->actingAs($this->client())->get('/')->assertSee('Mon profil')->assertDontSee('Espace employé');
    }

    public function test_le_menu_d_un_employe(): void
    {
        $this->actingAs($this->employe())->get('/')->assertSee('Espace employé');
    }

    #[TestWith(['/mentions-legales', '[À COMPLÉTER]'])]
    #[TestWith(['/cgv', '600,00 €'])]
    #[TestWith(['/confidentialite', 'Vos droits'])]
    public function test_les_pages_legales_sont_dans_le_pied_de_page(string $adresse, string $texte): void
    {
        $this->get('/')->assertSee('href="'.url($adresse).'"', false);
        $this->get($adresse)->assertOk()->assertSee($texte);
    }

    #[TestWith(['/inscription'])]
    #[TestWith(['/contact'])]
    public function test_les_formulaires_menent_a_la_politique_de_confidentialite(string $adresse): void
    {
        $this->get($adresse)->assertSee('Lire la politique de confidentialité');
    }
}
