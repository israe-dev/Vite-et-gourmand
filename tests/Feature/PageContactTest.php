<?php

namespace Tests\Feature;

use App\Mail\MessageDeContact;
use App\Models\Horaire;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\ComptesDeTest;
use Tests\TestCase;

class PageContactTest extends TestCase
{
    use ComptesDeTest;

    private const MESSAGE = [
        'titre' => 'Repas de famille',
        'description' => 'Bonjour, 12 personnes en juin.',
        'email' => 'visiteur.fictif@example.com',
    ];

    private const COORDONNEES = ['nom' => 'Martin', 'prenom' => 'Lina', 'telephone' => '0639980000'];

    private function document(TestResponse $reponse): DOMXPath
    {
        $document = new DOMDocument;
        // L'en-tête XML indique l'encodage : sans lui, les accents sont mal lus.
        @$document->loadHTML('<?xml encoding="utf-8"?>'.$reponse->assertOk()->getContent());

        return new DOMXPath($document);
    }

    private function texte(DOMXPath $page, string $chemin): string
    {
        return trim(preg_replace('/\s+/u', ' ', $page->evaluate("string({$chemin})")));
    }

    // Valeurs affichées dans les champs, dans l'ordre demandé.
    private function saisie(DOMXPath $page, array $noms): array
    {
        $valeurs = [];

        foreach ($noms as $nom) {
            $this->assertCount(1, $page->query("//main//*[@name='{$nom}']"), $nom);
            $valeurs[$nom] = $nom === 'description'
                ? $page->evaluate("string(//main//textarea[@name='{$nom}'])")
                : $page->evaluate("string(//main//input[@name='{$nom}']/@value)");
        }

        return $valeurs;
    }

    public function test_la_page_montre_les_coordonnees_et_les_horaires_de_la_base(): void
    {
        config(['atelier.telephone' => '05 36 49 12 34', 'atelier.adresse' => '8 rue Fictive', 'atelier.email' => 'atelier@example.com']);
        Horaire::where('jour', 2)->update(['heure_ouverture' => '10:15:00']);

        $page = $this->document($this->get('/contact'));
        $carte = '//section[@aria-labelledby="titre-coordonnees"]';

        $this->assertSame('Notre atelier 8 rue Fictive 33000 Bordeaux', $this->texte($page, "{$carte}//li[1]"));
        $this->assertSame('05 36 49 12 34', $this->texte($page, "{$carte}//a[@href='tel:+33536491234']"));
        $this->assertSame('atelier@example.com', $this->texte($page, "{$carte}//a[@href='mailto:atelier@example.com']"));
        $this->assertCount(7, $page->query("{$carte}//dl/div"));
        $this->assertSame('Mardi 10 h 15 à 18 h 00', $this->texte($page, "{$carte}//dl/div[2]"));
    }

    public function test_un_message_sans_coordonnees_est_accepte_et_l_email_n_a_pas_de_ligne_vide(): void
    {
        Mail::fake();

        // Un navigateur envoie les champs facultatifs, mais vides.
        $this->post('/contact', [...self::MESSAGE, 'nom' => '', 'prenom' => '', 'telephone' => ''])->assertSessionHas('succes');
        $this->post('/contact', self::MESSAGE)->assertSessionHas('succes');

        Mail::assertSent(MessageDeContact::class, 2);
        Mail::assertSent(MessageDeContact::class, function (MessageDeContact $mail) {
            $html = $mail->render();
            $this->assertStringNotContainsString('Nom :', $html);
            $this->assertStringNotContainsString('Prénom :', $html);
            $this->assertStringNotContainsString('Téléphone :', $html);
            $this->assertDoesNotMatchRegularExpression('/<br>\s*<br>/', $html);

            return true;
        });
    }

    public function test_un_message_complet_affiche_les_coordonnees_echappees(): void
    {
        Mail::fake();

        // Le téléphone est saisi avec des espaces, comme dans l'exemple du champ.
        $this->post('/contact', [...self::MESSAGE, 'nom' => '<b>Martin</b>', 'prenom' => 'Lina', 'telephone' => '06 39 98 00 00'])
            ->assertSessionHasNoErrors()->assertSessionHas('succes');

        Mail::assertSent(MessageDeContact::class, function (MessageDeContact $mail) {
            $html = $mail->render();
            $this->assertStringContainsString('<strong>Nom :</strong> &lt;b&gt;Martin&lt;/b&gt;', $html);
            $this->assertStringNotContainsString('<b>Martin', $html);
            $this->assertStringContainsString('<strong>Prénom :</strong> Lina', $html);
            $this->assertStringContainsString('<strong>Téléphone :</strong> 0639980000', $html);

            return $mail->hasTo(config('atelier.email'))
                && $mail->hasReplyTo(self::MESSAGE['email'])
                && $mail->hasSubject('Contact : Repas de famille');
        });
    }

    public function test_un_telephone_incorrect_est_refuse_et_la_saisie_est_gardee(): void
    {
        Mail::fake();
        $envoi = [...self::MESSAGE, ...self::COORDONNEES, 'telephone' => '12345'];

        $page = $this->document($this->from('/contact')->followingRedirects()->post('/contact', $envoi));

        $this->assertStringContainsString('numéro à 10 chiffres', $this->texte($page, '//*[@id="telephone-erreur"]'));
        $this->assertCount(1, $page->query('//input[@name="telephone" and @aria-invalid="true" and @aria-describedby="telephone-erreur"]'));
        $this->assertSame($envoi, $this->saisie($page, array_keys($envoi)));
        Mail::assertNothingSent();
    }

    public function test_l_erreur_du_message_reprend_le_nom_de_l_etiquette(): void
    {
        Mail::fake();

        $this->post('/contact', [...self::MESSAGE, 'description' => ''])
            ->assertSessionHasErrors(['description' => 'Le champ message est obligatoire.']);

        Mail::assertNothingSent();
    }

    public function test_un_visiteur_trouve_des_champs_vides_et_un_client_ses_informations(): void
    {
        $noms = ['nom', 'prenom', 'email', 'telephone', 'titre', 'description'];
        $this->assertSame(array_fill_keys($noms, ''), $this->saisie($this->document($this->get('/contact')), $noms));

        $client = $this->client();
        $this->assertNotEmpty($client->telephone);
        $page = $this->document($this->actingAs($client)->get('/contact'));
        $this->assertSame(
            [...$client->only(['nom', 'prenom', 'email', 'telephone']), 'titre' => '', 'description' => ''],
            $this->saisie($page, $noms)
        );
    }

    public function test_une_panne_d_email_garde_les_six_valeurs_et_rien_de_personnel_dans_les_journaux(): void
    {
        $envoi = [...self::MESSAGE, ...self::COORDONNEES];
        Mail::shouldReceive('to->send')->andThrow(new RuntimeException('Refus : '.implode(' ', $envoi)));
        Log::shouldReceive('error')->once()->withArgs(function (string $message, array $contexte) use ($envoi) {
            foreach ($envoi as $valeur) {
                $this->assertStringNotContainsString($valeur, $message.json_encode($contexte, JSON_UNESCAPED_UNICODE));
            }

            return true;
        });

        $reponse = $this->from('/contact')->followingRedirects()->post('/contact', $envoi);

        $reponse->assertSee('Votre message n\'a pas pu être envoyé.');
        $this->assertSame($envoi, $this->saisie($this->document($reponse), array_keys($envoi)));
    }
}
