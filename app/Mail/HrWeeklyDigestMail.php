<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class HrWeeklyDigestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $digest, public string $recipientName = '') {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[ProPeople] Ringkasan SDM Mingguan — ' . now()->format('d F Y'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.hr-weekly-digest', with: ['d' => $this->digest, 'name' => $this->recipientName]);
    }
}
