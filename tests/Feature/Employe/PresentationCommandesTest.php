<?php

namespace Tests\Feature\Employe;

use App\Models\Commande;
use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\ComptesDeTest;
use Tests\TestCase;

// Ce que l'équipe voit. Les règles elles-mêmes sont vérifiées par StatutsTest et PretMaterielTest.
// Commandes de départ : 10 acceptée, 11 en attente, 6 en attente du matériel avec un prêt, 1 terminée, 5 annulée.
class PresentationCommandesTest extends TestCase
{
    use ComptesDeTest;

    private const ETAPE = '//form[contains(@action, "/statut")]';

    private const PRET = '//form[contains(@action, "/pret")]';

    private const ANNULATION = '//form[contains(@action, "/annulation")]';

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->employe());
    }

    private function lire(string $html): DOMXPath
    {
        $document = new DOMDocument;
        // L'en-tête XML indique l'encodage : sans lui, les accents sont mal lus.
        @$document->loadHTML('<?xml encoding="utf-8"?>'.$html);

        return new DOMXPath($document);
    }

    private function page(string $adresse): DOMXPath
    {
        return $this->lire($this->get($adresse)->assertOk()->getContent());
    }

    private function textes(DOMXPath $page, string $chemin): array
    {
        return array_map(fn ($element) => trim($element->textContent), iterator_to_array($page->query($chemin)));
    }

    public function test_la_liste_est_une_table_avec_six_colonnes(): void
    {
        $page = $this->page('/espace-employe/commandes');

        $this->assertSame(['Référence', 'Client', 'Menu', 'Prestation', 'Total', 'Statut'], $this->textes($page, '//table/thead//th[@scope="col"]'));
        $this->assertCount(1, $page->query('//table/caption'));
        $this->assertCount(Commande::count(), $page->query('//table/tbody/tr'));
    }

    #[TestWith(['VG-2026-0011', 'badge-attente', 'En attente'])]
    #[TestWith(['VG-2026-0010', 'badge-en-cours', 'Acceptée'])]
    #[TestWith(['VG-2026-0006', 'badge-materiel', 'En attente du retour de matériel'])]
    #[TestWith(['VG-2026-0007', 'badge-fait', 'Livrée'])]
    #[TestWith(['VG-2026-0005', 'badge-annule', 'Annulée'])]
    public function test_chaque_statut_a_son_badge(string $reference, string $classe, string $libelle): void
    {
        $ligne = "//tbody/tr[th[normalize-space()='{$reference}']]";

        $this->assertSame([$libelle], $this->textes($this->page('/espace-employe/commandes'), "{$ligne}//span[contains(@class, '{$classe}')]"));
    }

    public function test_chaque_reference_mene_a_sa_commande(): void
    {
        $liens = $this->page('/espace-employe/commandes')->query('//tbody//th[@scope="row"]/a');
        $this->assertGreaterThan(0, $liens->length);

        foreach ($liens as $lien) {
            $id = Commande::where('reference', $lien->textContent)->value('id');
            $this->assertSame(route('employe.commandes.detail', $id), $lien->getAttribute('href'));
        }
    }

    public function test_une_liste_vide_affiche_une_phrase_sans_table(): void
    {
        $this->get('/espace-employe/commandes?client=personne-inconnue')->assertOk()
            ->assertSee('Nombre de commandes : 0')
            ->assertSee('Aucune commande à afficher.')
            ->assertDontSee('<table', false);
    }

    // Les copies sont écrites directement dans la base SQL de test, puis annulées. MongoDB n'est pas utilisé. Le total est calculé par la base.
    public function test_les_pages_suivantes_gardent_les_filtres(): void
    {
        for ($numero = 1; $numero <= 20; $numero++) {
            Commande::find(11)->replicate(['total'])->forceFill(['reference' => "TEST-{$numero}"])->save();
        }

        $premiere = $this->page('/espace-employe/commandes?statut=en_attente&client=nadia');
        $this->assertCount(20, $premiere->query('//tbody/tr'));
        $suivante = $premiere->query('//a[@rel="next"]')->item(0)->getAttribute('href');
        $this->assertStringContainsString('statut=en_attente', $suivante);
        $this->assertStringContainsString('client=nadia', $suivante);

        $seconde = $this->page($suivante);
        $this->assertCount(1, $seconde->query('//tbody/tr'));
        $this->assertCount(1, $seconde->query('//a[@rel="prev"]'));
    }

    // Étape suivante, formulaire de prêt, annulation : présents (1) ou absents (0).
    #[TestWith([11, 1, 1, 1], 'en attente')]
    #[TestWith([6, 1, 0, 0], 'en attente du matériel')]
    #[TestWith([1, 0, 0, 0], 'terminée')]
    #[TestWith([5, 0, 0, 0], 'annulée')]
    public function test_le_detail_montre_seulement_les_actions_possibles(int $id, int $etape, int $pret, int $annulation): void
    {
        $page = $this->page("/espace-employe/commandes/{$id}");

        $this->assertCount($etape, $page->query(self::ETAPE));
        $this->assertCount($pret, $page->query(self::PRET));
        $this->assertCount($annulation, $page->query(self::ANNULATION));

        $identifiants = array_map(fn ($attribut) => $attribut->value, iterator_to_array($page->query('//@id')));
        $this->assertSame(array_unique($identifiants), $identifiants);
    }

    public function test_le_detail_annonce_le_statut_et_l_etape_suivante(): void
    {
        $page = $this->page('/espace-employe/commandes/11');

        $this->assertSame(['Statut : En attente'], $this->textes($page, '//div[h1]/p'));
        $this->assertSame(["Passer au statut «\u{A0}Acceptée\u{A0}»"], $this->textes($page, self::ETAPE.'//button'));
        $this->assertSame('acceptee', $page->query(self::ETAPE.'//input[@name="nouveau_statut"]')->item(0)->getAttribute('value'));
    }

    public function test_le_materiel_prete_est_affiche(): void
    {
        $this->get('/espace-employe/commandes/6')->assertSeeInOrder(['Suivi', 'Matériel prêté', 'À rendre au plus tard le', '5 janvier 2027', 'Pas encore rendu']);
    }

    public function test_apres_une_annulation_refusee_la_confirmation_reste_ouverte(): void
    {
        $detail = '/espace-employe/commandes/11';
        $this->assertCount(0, $this->page($detail)->query('//details[@open]'));

        $reponse = $this->from($detail)->followingRedirects()->post("{$detail}/annulation", ['motif' => '', 'mode_contact' => 'gsm']);
        $page = $this->lire($reponse->assertOk()->getContent());

        $this->assertCount(1, $page->query('//details[@open]'.self::ANNULATION));
        $this->assertCount(1, $page->query('//details[@open]//p[@id="motif-erreur"]'));
    }
}
