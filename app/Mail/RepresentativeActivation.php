<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class RepresentativeActivation extends Mailable
{
    public function __construct(public string $activationUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('تفعيل حساب مندوب المخيم | سند المخيمات'));
    }

    public function content(): Content
    {
        return new Content(text: 'emails.representative-activation');
    }
}
