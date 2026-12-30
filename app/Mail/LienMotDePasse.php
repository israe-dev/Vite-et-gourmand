<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class LienMotDePasse extends Mailable
{
    public string $lien;

    public function __construct(string $email, string $jeton)
    {
        // Le domaine vient de la configuration, pas de la requête : un pirate ne peut pas le remplacer.
        // Le jeton est après le « ? », partie que le journal d'Apache n'enregistre pas.
        $this->lien = rtrim(config('app.url'), '/')
            .route('mot-de-passe.choisir', ['token' => $jeton, 'email' => $email], absolute: false);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Choisir un nouveau mot de passe');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.lien-mot-de-passe');
    }
}
