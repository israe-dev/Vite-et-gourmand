<?php

namespace Tests\Feature\Employe;

use App\Models\Commande;
use App\Models\Menu;
use App\Models\Plat;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\ComptesDeTest;
use Tests\PhotosDeTest;
use Tests\TestCase;

// Menu 3 : jamais commandé. Menu 4 : déjà commandé, 24 €, stock 15. Plat 9 : utilisé dans les menus 4 et 7.
class CatalogueTest extends TestCase
{
    use ComptesDeTest;
    use PhotosDeTest;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs($this->employe());
    }

    private function menu(array $changements = []): array
    {
        return [
            'titre' => 'Menu de test',
            'description' => 'Une description.',
            'conditions' => 'À commander 5 jours avant.',
            'theme_id' => 3,
            'regime_id' => 2,
            'nb_personnes_minimum' => 3,
            'prix_par_personne' => '19.90',
            'delai_commande_jours' => 5,
            'stock_commandes' => 7,
            'plats' => [5, 10],
            ...$changements,
        ];
    }

    public function test_un_menu_cree_est_visible_sur_le_site(): void
    {
        $this->post('/espace-employe/menus', $this->menu())->assertSessionHasNoErrors();

        $menu = Menu::firstWhere('titre', 'Menu de test');
        $this->assertTrue($menu->fresh()->actif);
        $this->get("/menus/{$menu->id}")->assertOk()
            ->assertSee("19,90\u{A0}€")->assertSee('À commander 5 jours avant.')->assertSee('Tartare de betterave')->assertSee('Sulfites');
    }

    #[TestWith(['titre', ''])]
    #[TestWith(['titre', 'Menu de Pâques'])]
    #[TestWith(['prix_par_personne', '0'])]
    #[TestWith(['prix_par_personne', '19.999'])]
    #[TestWith(['nb_personnes_minimum', 0])]
    #[TestWith(['stock_commandes', -1])]
    #[TestWith(['theme_id', 99])]
    #[TestWith(['plats', []])]
    public function test_un_menu_incorrect_est_refuse(string $champ, mixed $valeur): void
    {
        $this->post('/espace-employe/menus', $this->menu([$champ => $valeur]))->assertSessionHasErrors($champ);
        $this->assertDatabaseCount('menus', 7);
    }

    public function test_un_nouveau_prix_ne_change_pas_une_commande_passee(): void
    {
        $avant = Commande::find(10)->getAttributes();

        $this->put('/espace-employe/menus/4', $this->menu(['titre' => 'Menu Terroir Bordelais', 'prix_par_personne' => '99.00', 'stock_affiche' => 15]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('menus', ['id' => 4, 'prix_par_personne' => 99, 'stock_commandes' => 7]);
        $this->assertSame($avant, Commande::find(10)->getAttributes());
        $this->assertSame([5, 10], Menu::find(4)->plats->pluck('id')->sort()->values()->all());
    }

    // L'employé a ouvert la page avec un stock de 15. Un client commande : il reste 14.
    public function test_une_commande_pendant_la_saisie_n_est_pas_oubliee_dans_le_stock(): void
    {
        Menu::whereKey(4)->update(['stock_commandes' => 14]);

        $this->put('/espace-employe/menus/4', $this->menu(['stock_commandes' => 15, 'stock_affiche' => 15]))->assertSessionHasNoErrors();
        $this->assertSame(14, Menu::find(4)->stock_commandes);

        $this->put('/espace-employe/menus/4', $this->menu(['stock_commandes' => 20, 'stock_affiche' => 15]))->assertSessionHasErrors('stock_commandes');
        $this->assertSame(14, Menu::find(4)->stock_commandes);
    }

    public function test_un_menu_deja_commande_est_desactive_puis_reactive(): void
    {
        $this->get('/espace-employe/menus')->assertSee('il est désactivé');
        $this->delete('/espace-employe/menus/4')->assertSessionHas('succes', fn ($message) => str_contains($message, 'désactivé, pas supprimé'));

        $this->assertDatabaseHas('menus', ['id' => 4, 'actif' => 0]);
        $this->get('/menus/4')->assertNotFound();
        $this->get('/espace-employe/commandes/10')->assertOk()->assertSee('Menu Terroir Bordelais');

        $this->post('/espace-employe/menus/4/reactivation');
        $this->get('/menus/4')->assertOk();
    }

    public function test_un_menu_jamais_commande_est_supprime_avec_ses_photos_ajoutees(): void
    {
        $this->post('/espace-employe/menus/3/photos', ['photo' => $this->jpeg(), 'texte_alternatif' => 'Photo ajoutée']);
        $this->assertCount(1, Storage::disk('public')->allFiles());

        $this->delete('/espace-employe/menus/3')->assertSessionHas('succes', 'Le menu est supprimé.');

        $this->assertDatabaseMissing('menus', ['id' => 3]);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertFileExists(public_path('images/menus/paques-1.jpg'));
    }

    public function test_un_plat_est_cree_modifie_puis_supprime(): void
    {
        $this->post('/espace-employe/plats', ['nom' => 'Plat de test', 'type' => 'plat', 'allergenes' => [1, 7]])->assertSessionHasNoErrors();
        $plat = Plat::firstWhere('nom', 'Plat de test');
        $this->assertSame([1, 7], $plat->allergenes->pluck('id')->sort()->values()->all());

        // Tout décocher retire tous les allergènes.
        $this->put("/espace-employe/plats/{$plat->id}", ['nom' => 'Plat renommé', 'type' => 'dessert'])->assertSessionHasNoErrors();
        $this->assertSame([], $plat->fresh()->allergenes->all());

        $this->delete("/espace-employe/plats/{$plat->id}")->assertSessionHas('succes', 'Le plat est supprimé.');
        $this->assertDatabaseMissing('plats', ['id' => $plat->id]);
    }

    public function test_un_plat_utilise_est_desactive_et_disparait_du_site(): void
    {
        $this->delete('/espace-employe/plats/9')->assertSessionHas('succes', fn ($message) => str_contains($message, 'désactivé, pas supprimé'));

        $this->assertDatabaseHas('plats', ['id' => 9, 'actif' => 0]);
        $this->assertDatabaseHas('menu_plat', ['menu_id' => 4, 'plat_id' => 9]);
        $this->get('/menus/4')->assertOk()->assertDontSee('Entrecôte sauce bordelaise</strong>', false);

        $this->post('/espace-employe/plats/9/reactivation');
        $this->get('/menus/4')->assertSee('Entrecôte sauce bordelaise</strong>', false);
    }

    #[TestWith(['nom', 'Salade landaise'])]
    #[TestWith(['type', 'boisson'])]
    #[TestWith(['allergenes', [99]])]
    public function test_un_plat_incorrect_est_refuse(string $champ, mixed $valeur): void
    {
        $this->post('/espace-employe/plats', ['nom' => 'Plat de test', 'type' => 'plat', $champ => $valeur])->assertSessionHasErrors();
        $this->assertDatabaseCount('plats', 16);
    }

    public function test_actif_envoye_par_le_navigateur_est_ignore(): void
    {
        $this->put('/espace-employe/menus/4', $this->menu(['stock_affiche' => 15, 'actif' => 0]));
        $this->put('/espace-employe/plats/9', ['nom' => 'Entrecôte', 'type' => 'plat', 'actif' => 0]);

        $this->assertTrue(Menu::find(4)->actif);
        $this->assertTrue(Plat::find(9)->actif);
    }
}
