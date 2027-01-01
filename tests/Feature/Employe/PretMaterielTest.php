<?php

namespace Tests\Feature\Employe;

use App\Mail\CommandeTerminee;
use App\Mail\RetourMateriel;
use App\Models\Commande;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\ComptesDeTest;
use Tests\NettoieStatistiques;
use Tests\TestCase;

// Commande 8 : en cours de livraison, sans prêt. Commande 6 : en attente du matériel, avec un prêt.
class PretMaterielTest extends TestCase
{
    use ComptesDeTest;
    use NettoieStatistiques;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        // Vendredi : les 10 jours ouvrés traversent trois week-ends, Noël et le jour de l'an.
        $this->travelTo('2026-12-18 19:00:00');
        $this->actingAs($this->employe());
    }

    private function preter(int $id, string $materiel = 'Vaisselle pour 6 personnes')
    {
        return $this->post("/espace-employe/commandes/{$id}/pret", ['materiel' => $materiel]);
    }

    private function passerA(int $id, string $statut)
    {
        return $this->post("/espace-employe/commandes/{$id}/statut", ['nouveau_statut' => $statut]);
    }

    public function test_avec_un_pret_le_retour_est_obligatoire_avant_la_fin(): void
    {
        $this->preter(8)->assertSessionHas('succes');
        $this->passerA(8, 'livree');

        $this->passerA(8, 'terminee')->assertSessionHas('erreur');
        $this->assertSame('livree', Commande::find(8)->statut->value);

        $this->passerA(8, 'attente_retour_materiel')->assertSessionHas('succes');
        $this->assertDatabaseHas('prets_materiel', ['commande_id' => 8, 'date_limite_retour' => '2027-01-05', 'date_retour' => null]);

        $this->travelTo('2026-12-28 10:00:00');
        $this->passerA(8, 'terminee')->assertSessionHas('succes');
        $this->assertDatabaseHas('prets_materiel', ['commande_id' => 8, 'date_retour' => '2026-12-28']);
        Mail::assertSent(CommandeTerminee::class, 1);
    }

    public function test_sans_pret_la_commande_n_attend_pas_de_materiel(): void
    {
        $this->passerA(8, 'livree');

        $this->passerA(8, 'attente_retour_materiel')->assertSessionHas('erreur');
        $this->passerA(8, 'terminee')->assertSessionHas('succes');
        Mail::assertNotSent(RetourMateriel::class);
    }

    public function test_l_e_mail_donne_la_date_les_frais_et_le_contact(): void
    {
        $this->preter(8);
        $this->passerA(8, 'livree');
        $this->passerA(8, 'attente_retour_materiel');

        Mail::assertSentCount(1);
        Mail::assertSent(RetourMateriel::class, function (RetourMateriel $mail) {
            $texte = $mail->render();

            return $mail->hasTo(Commande::find(8)->utilisateur->email)
                && str_contains($texte, '5 janvier 2027')
                && str_contains($texte, "600,00\u{A0}€")
                && str_contains($texte, config('atelier.email'));
        });
    }

    public function test_un_seul_pret_par_commande(): void
    {
        $this->preter(8);
        $this->preter(8, 'Un deuxième prêt')->assertSessionHas('erreur');

        $this->assertDatabaseHas('prets_materiel', ['commande_id' => 8, 'description' => 'Vaisselle pour 6 personnes', 'montant_penalite' => 600]);
        $this->assertDatabaseMissing('prets_materiel', ['description' => 'Un deuxième prêt']);
    }

    #[TestWith([1], 'terminée')]
    #[TestWith([5], 'annulée')]
    public function test_pas_de_pret_apres_la_fin(int $id): void
    {
        $this->preter($id)->assertSessionHas('erreur');
        $this->assertDatabaseMissing('prets_materiel', ['commande_id' => $id]);
    }

    public function test_une_description_vide_est_refusee(): void
    {
        $this->preter(8, '')->assertSessionHasErrors('materiel');
    }
}
