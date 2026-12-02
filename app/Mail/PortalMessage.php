<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

class PortalMessage extends Mailable
{
    public function __construct(public string $heading, public string $bodyText, private string $messageIdentifier) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->heading);
    }

    public function content(): Content
    {
        return new Content(text: 'communications.mail', with: ['bodyText' => $this->bodyText]);
    }

    public function headers(): Headers
    {
        return new Headers(messageId: $this->messageIdentifier);
    }
}
