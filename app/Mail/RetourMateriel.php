<?php

namespace App\Mail;

use App\Models\Commande;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class RetourMateriel extends Mailable
{
    public function __construct(public Commande $commande) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Matériel à rendre : commande '.$this->commande->reference);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.retour-materiel');
    }
}
