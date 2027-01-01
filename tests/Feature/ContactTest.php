<?php

namespace Tests\Feature;

use App\Mail\MessageDeContact;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class ContactTest extends TestCase
{
    private const MESSAGE = [
        'titre' => 'Repas de famille',
        'description' => 'Bonjour, <b>12 personnes</b> en juin.',
        'email' => 'visiteur.fictif@example.com',
    ];

    public function test_le_message_est_envoye_a_l_entreprise(): void
    {
        Mail::fake();

        $this->post('/contact', self::MESSAGE)->assertRedirect('/contact')->assertSessionHas('succes');

        Mail::assertSent(MessageDeContact::class, fn (MessageDeContact $mail) => $mail->hasTo(config('atelier.email'))
            && $mail->hasReplyTo('visiteur.fictif@example.com')
            && $mail->hasSubject('Contact : Repas de famille')
            && str_contains($mail->render(), '&lt;b&gt;12 personnes&lt;/b&gt;'));
    }

    public function test_une_panne_d_email_garde_la_saisie_et_n_ecrit_rien_de_personnel_dans_les_journaux(): void
    {
        Mail::shouldReceive('to->send')->andThrow(new RuntimeException('Refus pour visiteur.fictif@example.com'));
        Log::shouldReceive('error')->once()->withArgs(
            fn (string $message, array $contexte) => ! str_contains($message.json_encode($contexte), 'visiteur.fictif')
        );

        $this->from('/contact')->followingRedirects()->post('/contact', self::MESSAGE)
            ->assertSee('Votre message n\'a pas pu être envoyé.')
            ->assertSee(self::MESSAGE['titre'])
            ->assertSee(self::MESSAGE['description'])
            ->assertSee(self::MESSAGE['email']);
    }

    public function test_les_trois_champs_sont_verifies(): void
    {
        Mail::fake();

        $this->post('/contact', ['titre' => '', 'description' => 'court', 'email' => 'invalide'])
            ->assertSessionHasErrors(['titre', 'description', 'email']);

        Mail::assertNothingSent();
    }
}
