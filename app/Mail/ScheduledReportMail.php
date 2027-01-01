<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ScheduledReportMail extends Mailable
{
    public function __construct(public string $reportName, public string $binary, public string $fileName)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'ProPeople — ' . $this->reportName . ' (' . now()->format('d/m/Y') . ')');
    }

    public function content(): Content
    {
        return new Content(htmlString: '<p>Terlampir laporan <strong>' . e($this->reportName) . '</strong> per ' . now()->format('d/m/Y') . '.</p><p style="color:#666;font-size:12px">Dikirim otomatis oleh ProPeople. Atur jadwal di menu Laporan Terjadwal.</p>');
    }

    public function attachments(): array
    {
        return [Attachment::fromData(fn () => $this->binary, $this->fileName)->withMime('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')];
    }
}
