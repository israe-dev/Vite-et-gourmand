<?php

namespace Tests\Feature;

use App\Models\Menu;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\ComptesDeTest;
use Tests\TestCase;

class MenusTest extends TestCase
{
    use ComptesDeTest;

    // Numéros attendus, du moins cher au plus cher. Le menu 7 est désactivé.
    public static function filtres(): array
    {
        return [
            'aucun filtre' => ['', [5, 4, 2, 3, 1, 6]],
            'prix maximum, borne comprise' => ['prix_max=24', [5, 4]],
            'fourchette basse' => ['fourchette=moins-de-25', [5, 4]],
            'fourchette moyenne' => ['fourchette=25-a-35', [2, 3, 1]],
            'fourchette haute' => ['fourchette=plus-de-35', [6]],
            'thème Noël' => ['theme=1', [2, 1]],
            'régime végétarien' => ['regime=2', [5]],
            'groupe de 4 personnes' => ['personnes=4', [5, 4, 2]],
            'thème et régime' => ['theme=1&regime=3', [2]],
            'les cinq filtres' => ['prix_max=30&fourchette=25-a-35&theme=1&regime=3&personnes=10', [2]],
            'aucun résultat' => ['theme=2&regime=3', []],
            'champs vides ignorés' => ['prix_max=&fourchette=&theme=1&regime=&personnes=', [2, 1]],
        ];
    }

    #[DataProvider('filtres')]
    public function test_les_filtres_donnent_les_memes_menus_avec_et_sans_javascript(string $filtres, array $attendus): void
    {
        foreach (['/menus?', '/menus/filtrer?'] as $adresse) {
            $menus = $this->get($adresse.$filtres)->assertOk()->viewData('menus');
            $this->assertSame($attendus, $menus->pluck('id')->all());
        }
    }

    public function test_le_fragment_contient_l_annonce_mais_pas_la_page_entiere(): void
    {
        $this->get('/menus/filtrer?theme=1')
            ->assertSee('data-annonce="2 menus trouvés."', false)
            ->assertDontSee('<html', false);

        $this->get('/menus?theme=1')->assertSee('aria-live="polite">2 menus trouvés.', false);
    }

    #[TestWith(['prix_max=abc', 'prix_max'])]
    #[TestWith(['fourchette=gratuit', 'fourchette'])]
    #[TestWith(['theme=999', 'theme'])]
    #[TestWith(['regime[]=1', 'regime'])]
    #[TestWith(['personnes=-3', 'personnes'])]
    public function test_un_filtre_incorrect_est_refuse(string $filtre, string $champ): void
    {
        $this->get('/menus?'.$filtre)->assertRedirect('/menus')->assertSessionHasErrors($champ);
        $this->getJson('/menus/filtrer?'.$filtre)->assertUnprocessable();
    }

    public function test_un_menu_desactive_est_invisible(): void
    {
        $this->get('/menus')->assertDontSee('Menu Brasserie');
        $this->get('/menus/7')->assertNotFound();
        $this->get('/menus/999')->assertNotFound();
    }

    public function test_la_fiche_montre_les_plats_les_allergenes_les_conditions_et_le_stock(): void
    {
        $this->get('/menus/4')->assertOk()
            ->assertSee("24,00\u{A0}€")
            ->assertSee('À commander au moins 3 jours avant la prestation.')
            ->assertSee('Entrecôte sauce bordelaise et pommes de terre')
            ->assertSeeInOrder(['Commandes encore possibles', '15', 'à partir de 9 personnes'])
            ->assertSeeInOrder(['Entrées', 'Salade landaise', 'Fruits à coque, Moutarde, Sulfites', 'Plats', 'Desserts']);
    }

    public function test_un_visiteur_se_connecte_puis_arrive_au_formulaire_du_menu_choisi(): void
    {
        $this->get('/menus/4')->assertSee(route('commande.creer', 4), false);
        $this->get('/commander/4')->assertRedirect('/connexion');

        $this->post('/connexion', ['email' => 'camille.client@example.com', 'password' => 'Client-Demo2026!'])
            ->assertRedirect('/commander/4');
    }

    // L'ancien lien /connexion?menu= ne sert plus : aucune adresse de retour ne vient de l'URL.
    public function test_le_retour_apres_connexion_ne_vient_jamais_de_l_adresse(): void
    {
        $this->get('/connexion?menu=https://pirate.invalid')->assertOk();
        $this->get('/connexion?menu[]=4')->assertOk();

        $this->assertNull(session('url.intended'));
    }

    public function test_un_client_connecte_peut_commander(): void
    {
        $this->actingAs($this->client())->get('/menus/4')->assertSee(route('commande.creer', 4), false);
    }

    public function test_l_equipe_ne_voit_pas_le_bouton_commander(): void
    {
        $this->actingAs($this->employe())->get('/menus/4')
            ->assertSee('utilisez un compte client')
            ->assertDontSee('>Commander<', false);
    }

    public function test_un_menu_epuise_ne_peut_pas_etre_commande(): void
    {
        Menu::whereKey(4)->update(['stock_commandes' => 0]);

        $this->get('/menus/4')->assertSee('Épuisé pour le moment')->assertDontSee('>Commander<', false);
    }
}
