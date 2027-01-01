<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Le mot de passe n'est pas donné à cette classe : il ne peut donc pas être dans l'e-mail.
class CompteEmploye extends Mailable
{
    public function __construct(public string $identifiant) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre compte employé Vite & Gourmand');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.compte-employe');
    }
}
