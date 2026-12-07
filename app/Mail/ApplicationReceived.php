<?php

namespace App\Mail;

use App\Enums\PageFormType;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ApplicationReceived extends Mailable
{
    public function __construct(public readonly PageFormType $type, public readonly string $panelUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'MÜMDER · '.$this->type->getLabel().' alındı');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.application-received');
    }
}
