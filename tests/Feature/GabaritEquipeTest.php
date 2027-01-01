<?php

namespace Tests\Feature;

use App\Enums\StatutCommande;
use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\ComptesDeTest;
use Tests\TestCase;

class GabaritEquipeTest extends TestCase
{
    use ComptesDeTest;

    private const LIENS_EMPLOYE = [
        'Accueil' => '/espace-employe',
        'Commandes' => '/espace-employe/commandes',
        'Avis' => '/espace-employe/avis',
        'Menus' => '/espace-employe/menus',
        'Plats' => '/espace-employe/plats',
        'Horaires' => '/espace-employe/horaires',
    ];

    // Dans l'ordre du menu : le Dashboard vient juste après l'accueil.
    private const LIENS_ADMINISTRATEUR = [
        'Accueil' => '/espace-employe',
        'Dashboard' => '/espace-admin/statistiques',
        'Commandes' => '/espace-employe/commandes',
        'Avis' => '/espace-employe/avis',
        'Menus' => '/espace-employe/menus',
        'Plats' => '/espace-employe/plats',
        'Horaires' => '/espace-employe/horaires',
        'Employés' => '/espace-admin/employes',
    ];

    // Liens trouvés dans la page : texte => adresse sans le nom du site.
    private function liens(string $adresse, string $chemin): array
    {
        $document = new DOMDocument;
        // L'en-tête XML indique l'encodage : sans lui, les accents sont mal lus.
        @$document->loadHTML('<?xml encoding="utf-8"?>'.$this->get($adresse)->assertOk()->getContent());
        $liens = [];

        foreach ((new DOMXPath($document))->query($chemin) as $lien) {
            $liens[trim($lien->textContent)] = str_replace(url('/'), '', $lien->getAttribute('href'));
        }

        return $liens;
    }

    public function test_un_employe_voit_ses_six_liens_et_rien_de_l_administrateur(): void
    {
        $this->actingAs($this->employe());

        $this->assertSame(self::LIENS_EMPLOYE, $this->liens('/espace-employe', '//nav//a'));
        $this->get('/espace-employe')->assertSee('<h1>Espace employé</h1>', false)
            ->assertDontSee('espace-admin')->assertDontSee('Dashboard');
    }

    public function test_l_administrateur_voit_aussi_le_dashboard_et_les_employes(): void
    {
        $this->actingAs($this->administrateur());

        $this->assertSame(self::LIENS_ADMINISTRATEUR, $this->liens('/espace-employe', '//nav//a'));
        $this->get('/espace-employe')->assertSee('<h1>Espace administrateur</h1>', false)
            ->assertSeeInOrder(['Gérer le site', 'Ouvrir le Dashboard', 'Voir les avis']);
        $this->get('/espace-admin/statistiques')->assertSee('<title>Dashboard |', false)
            ->assertSeeInOrder(['<h1>Dashboard</h1>', 'Statistiques par menu</h2>'], false);
    }

    #[TestWith(['/espace-employe', 'page', 'Accueil'])]
    #[TestWith(['/espace-employe/commandes', 'page', 'Commandes'])]
    #[TestWith(['/espace-employe/commandes/11', 'true', 'Commandes'])]
    #[TestWith(['/espace-employe/menus/4/modifier', 'true', 'Menus'])]
    #[TestWith(['/espace-admin/statistiques', 'page', 'Dashboard'])]
    #[TestWith(['/espace-admin/employes/creer', 'true', 'Employés'])]
    public function test_la_page_active_est_marquee(string $adresse, string $valeur, string $texte): void
    {
        $this->actingAs($this->administrateur());

        // Un seul lien actif, avec la bonne valeur.
        $this->assertSame([$texte], array_keys($this->liens($adresse, '//a[@aria-current]')));
        $this->assertSame([$texte], array_keys($this->liens($adresse, "//nav//a[@aria-current='{$valeur}']")));
        $this->get($adresse)->assertSee("Vous êtes ici : <strong>{$texte}</strong>", false);
    }

    public function test_le_pied_de_page_et_les_horaires_restent_sur_le_site_public_seulement(): void
    {
        $this->actingAs($this->administrateur());

        foreach (self::LIENS_ADMINISTRATEUR as $adresse) {
            $this->get($adresse)->assertOk()->assertDontSee('<footer', false)->assertDontSee('Mentions légales');
        }

        $this->get('/')->assertSee('<footer', false)->assertSeeInOrder(['Horaires', 'Lundi', 'Dimanche']);
    }

    public function test_les_pages_gardent_leur_javascript(): void
    {
        $this->actingAs($this->administrateur());

        $this->get('/espace-employe/commandes/11')->assertSee('js/equipe.js')->assertSee('js/commande.js');
        $this->get('/espace-admin/statistiques')->assertSee('js/equipe.js')
            ->assertSeeInOrder(['vendor/chartjs/chart-4.6.4.umd.min.js', 'js/statistiques.js']);
    }

    public function test_les_six_acces_de_l_accueil_menent_aux_bons_filtres(): void
    {
        $this->actingAs($this->employe());
        $attendus = [
            'Accepter les nouvelles commandes' => StatutCommande::EnAttente,
            'Lancer la préparation' => StatutCommande::Acceptee,
            'Voir ce que la cuisine prépare' => StatutCommande::EnPreparation,
            'Suivre les livraisons parties' => StatutCommande::EnCoursLivraison,
            'Terminer les commandes livrées' => StatutCommande::Livree,
            'Récupérer le matériel prêté' => StatutCommande::AttenteRetourMateriel,
        ];
        $liens = $this->liens('/espace-employe', '//main//a[contains(@href, "statut=")]');

        $this->assertCount(6, $liens);

        foreach (array_keys($liens) as $rang => $texte) {
            $action = array_keys($attendus)[$rang];
            $statut = $attendus[$action];

            // Le badge et l'action sont dans le même lien.
            $this->assertStringContainsString($statut->libelle(), $texte);
            $this->assertStringContainsString($action, $texte);
            $this->assertSame("/espace-employe/commandes?statut={$statut->value}", $liens[$texte]);
            $this->assertSame($statut->value, $this->get($liens[$texte])->assertOk()->viewData('filtres')['statut']);
        }
    }
}
