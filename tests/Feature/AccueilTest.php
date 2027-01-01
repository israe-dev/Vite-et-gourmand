<?php

namespace Tests\Feature;

use App\Models\Avis;
use App\Models\Menu;
use Tests\TestCase;

class AccueilTest extends TestCase
{
    public function test_seuls_les_avis_valides_sont_visibles(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Repas généreux et livraison à l\'heure.')
            ->assertSee('Camille, le 12 octobre 2026')
            ->assertDontSee('Équipe à l\'écoute')
            ->assertDontSee('Contenu hors sujet')
            // Le nom de famille n'est jamais publié.
            ->assertDontSee('Durand');
    }

    public function test_une_balise_script_dans_un_avis_est_affichee_comme_du_texte(): void
    {
        Avis::whereKey(1)->update(['commentaire' => '<script>alert(1)</script>']);

        $this->get('/')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_l_accueil_montre_trois_menus_actifs_et_disponibles(): void
    {
        Menu::whereKey(5)->update(['stock_commandes' => 0]);

        $reponse = $this->get('/')->assertDontSee('Menu Jardin de Saison')->assertDontSee('Menu Brasserie');

        $this->assertCount(3, $reponse->viewData('menus'));
    }
}
