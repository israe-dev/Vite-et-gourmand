<?php

namespace App\Mail;

use App\Models\Commande;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CommandeTerminee extends Mailable
{
    public string $lien;

    public function __construct(public Commande $commande)
    {
        // Comme pour le mot de passe oublié, le domaine vient de la configuration.
        $this->lien = rtrim(config('app.url'), '/').route('commandes.detail', $commande->id, absolute: false);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre avis sur la commande '.$this->commande->reference);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.commande-terminee');
    }
}
