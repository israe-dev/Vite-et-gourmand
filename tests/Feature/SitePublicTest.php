<?php

namespace Tests\Feature;

use App\Models\Horaire;
use App\Models\ImageMenu;
use App\Models\Menu;
use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\ComptesDeTest;
use Tests\TestCase;

class SitePublicTest extends TestCase
{
    use ComptesDeTest;

    private function page(string $adresse): DOMXPath
    {
        $document = new DOMDocument;
        // L'en-tête XML indique l'encodage : sans lui, les accents sont mal lus.
        @$document->loadHTML('<?xml encoding="utf-8"?>'.$this->get($adresse)->assertOk()->getContent());

        return new DOMXPath($document);
    }

    // Textes trouvés, avec un seul espace entre les mots.
    private function textes(DOMXPath $page, string $chemin): array
    {
        return array_map(fn ($element) => trim(preg_replace('/\s+/u', ' ', $element->textContent)), iterator_to_array($page->query($chemin)));
    }

    public function test_les_liens_du_centre_et_la_page_active(): void
    {
        $page = $this->page('/menus');

        $this->assertSame(['Accueil', 'Menus', 'Contact'], $this->textes($page, '//header//nav//a'));
        $this->assertSame(['Menus'], $this->textes($page, '//header//a[@aria-current="page"]'));
    }

    #[TestWith([null, ['Connexion' => '/connexion', "S'inscrire" => '/inscription']], 'visiteur')]
    #[TestWith(['client', ['Mes commandes' => '/mes-commandes', 'Mon profil' => '/mon-profil']], 'client')]
    #[TestWith(['employe', ['Espace employé' => '/espace-employe', 'Mon profil' => '/mon-profil']], 'employé')]
    #[TestWith(['administrateur', ['Espace administrateur' => '/espace-employe', 'Mon profil' => '/mon-profil']], 'administrateur')]
    public function test_chaque_personne_voit_seulement_ses_boutons(?string $compte, array $attendus): void
    {
        if ($compte) {
            $this->actingAs($this->{$compte}());
        }

        $page = $this->page('/');
        $liens = [];

        foreach ($page->query('//header//ul[@aria-label="Compte"]//a') as $lien) {
            $liens[$lien->textContent] = str_replace(url('/'), '', $lien->getAttribute('href'));
        }

        $this->assertSame($attendus, $liens);
        $deconnexion = '//header//form[@method="post" and input[@name="_token"]]/button';
        $this->assertSame($compte ? ['Déconnexion'] : [], $this->textes($page, $deconnexion));
    }

    public function test_le_pied_de_page(): void
    {
        Horaire::where('jour', 2)->update(['heure_ouverture' => '10:15:00']);
        $this->travelTo('2031-06-15 12:00:00');
        $page = $this->page('/');

        $this->assertSame(['Liens rapides', 'Horaires', 'Mentions légales'], $this->textes($page, '//footer//h2'));
        $this->assertSame(['Accueil', 'Menus', 'Contact'], $this->textes($page, '//footer//nav[1]//a'));
        $this->assertSame(['Mentions légales', 'Conditions générales de vente', 'Politique de confidentialité'], $this->textes($page, '//footer//nav[2]//a'));

        $horaires = $this->textes($page, '//footer//dl/div');
        $this->assertCount(7, $horaires);
        $this->assertStringContainsString('10 h 15', $horaires[1]);

        $this->assertSame(
            ['© 2031 Vite & Gourmand. Tous droits réservés.', 'Créé avec cœur pour les passionnés de cuisine.'],
            $this->textes($page, '//footer//div[contains(@class, "pied-bas")]/p')
        );
        $this->get('/')->assertDontSee('Événements');
    }

    #[TestWith(['/'])]
    #[TestWith(['/menus/4'])]
    public function test_aucun_lien_vide(string $adresse): void
    {
        $page = $this->page($adresse);

        $this->assertCount(0, $page->query('//a[not(@href) or @href="" or @href="#"]'));
        $this->assertSame(['Aller au contenu'], $this->textes($page, '//a[starts-with(@href, "#")]'));
        // Les réseaux sociaux n'ont pas encore d'adresse : aucun élément cliquable.
        $this->assertCount(4, $page->query('//footer//div[@aria-hidden="true"]//*[name()="svg"]'));
        $this->assertCount(0, $page->query('//footer//div[@aria-hidden="true"]//*[self::a or self::button or @tabindex]'));
    }

    #[TestWith(['/', 3])]
    #[TestWith(['/menus/4', 2])]
    public function test_le_carrousel_a_un_trait_par_photo_et_des_boutons_nommes(string $adresse, int $total): void
    {
        $page = $this->page($adresse);
        $noms = fn (string $chemin) => array_map(fn ($bouton) => $bouton->getAttribute('aria-label'), iterator_to_array($page->query("//*[@data-carrousel]{$chemin}")));
        $photos = array_map(fn ($numero) => "Photo {$numero} sur {$total}", range(1, $total));

        $this->assertCount($total, $page->query('//*[@data-carrousel]//img'));
        $this->assertSame(['Photo précédente', 'Photo suivante', ...$photos, 'Mettre en pause'], $noms('//button'));
        $this->assertSame(['Photo 1 sur '.$total], $noms('//button[@aria-current="true"]'));
        $this->assertCount(1, $page->query('//*[@data-carrousel]//button[@title="Mettre en pause"]'));
        // Le numéro de la photo est seulement lu à voix haute.
        $this->assertSame(['Photo 1 sur '.$total], $this->textes($page, '//*[@data-carrousel]//p[@role="status" and contains(@class, "visually-hidden")]'));
        // Sans JavaScript, aucun bouton inutile : tous sont cachés au départ.
        $this->assertCount(0, $page->query('//*[@data-carrousel]//button[not(ancestor-or-self::*[@hidden])]'));
    }

    // Menu 4 : deux photos. Menu 5 : une seule.
    public function test_une_fiche_a_un_carrousel_a_partir_de_deux_photos(): void
    {
        $photos = Menu::find(4)->images->pluck('texte_alternatif')->all();
        $this->assertCount(2, $photos);
        $deux = $this->page('/menus/4');
        $this->assertCount(1, $deux->query('//*[@data-carrousel]'));
        $this->assertSame($photos, array_map(fn ($image) => $image->getAttribute('alt'), iterator_to_array($deux->query('//*[@data-carrousel]//img'))));
        $this->get('/menus/4')->assertSee('js/carrousel.js');

        $une = $this->page('/menus/5');
        $this->assertCount(1, $une->query('//main//img'));
        $this->assertCount(0, $une->query('//*[@data-carrousel] | //main//button'));
        $this->get('/menus/5')->assertDontSee('js/carrousel.js');
    }

    public function test_une_fiche_sans_photo_s_affiche(): void
    {
        ImageMenu::where('menu_id', 5)->delete();

        $this->assertCount(0, $this->page('/menus/5')->query('//main//img | //*[@data-carrousel]'));
    }

    public function test_les_atouts_et_les_engagements_gardent_leurs_textes(): void
    {
        $page = $this->page('/');

        $this->assertSame([
            "Livraison à l'heureVos repas arrivent frais, au moment prévu.",
            'Adapté à vos besoinsDes menus classiques, végétariens, vegan ou sans gluten.',
            'Une expérience reconnue25 ans de savoir-faire à Bordeaux.',
        ], $this->textes($page, '//section[@aria-label="Nos atouts"]//div[contains(@class, "atout")]'));

        $engagement = '//section[@aria-labelledby="titre-engagements"]';
        $this->assertSame(['Notre engagement professionnel'], $this->textes($page, "{$engagement}//h2"));
        $this->assertSame([
            'Produits locaux : des ingrédients de la région bordelaise, en circuits courts.',
            'Allergènes : ils sont indiqués pour chaque plat, sur la fiche du menu.',
            "Respect des délais : une livraison à Bordeaux et dans les environs, à l'heure choisie.",
        ], $this->textes($page, "{$engagement}//li"));
    }
}
