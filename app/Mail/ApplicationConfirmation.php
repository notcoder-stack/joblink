<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ApplicationConfirmation extends Mailable
{
    public function __construct(public string $jobTitle, public string $company) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your application has been submitted | JobLink.ma');
    }

    public function content(): Content
    {
        return new Content(view: 'candidate.confirmation-email');
    }
}
