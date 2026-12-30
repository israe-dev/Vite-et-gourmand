<?php

namespace App\Mail;

use App\Models\Utilisateur;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class Bienvenue extends Mailable
{
    public function __construct(public Utilisateur $utilisateur) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Bienvenue chez Vite & Gourmand');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.bienvenue');
    }
}
