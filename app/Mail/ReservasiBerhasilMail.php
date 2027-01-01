<?php

namespace App\Mail;

use App\Models\Reservasi;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReservasiBerhasilMail extends Mailable
{
    use Queueable, SerializesModels;

    public Reservasi $reservasi;

    public function __construct(Reservasi $reservasi)
    {
        $this->reservasi = $reservasi;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tiket Reservasi Noona Salon - ' . $this->reservasi->kode,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reservasi_berhasil',
        );
    }
}