<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class MessageDeContact extends Mailable
{
    public function __construct(public string $titre, public string $description, public string $email) {}

    // L'expéditeur reste le site : « Répondre » écrit au visiteur grâce à replyTo.
    public function envelope(): Envelope
    {
        return new Envelope(replyTo: [$this->email], subject: 'Contact : '.$this->titre);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.message-de-contact');
    }
}
