<?php

declare(strict_types=1);

namespace App\Desa\Halaman\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Message from the contact form, sent to the village office address (spec 50 §12). */
class PesanKontak extends Mailable
{
    use Queueable;

    public function __construct(public readonly string $nama, public readonly string $email, public readonly string $subjek, public readonly string $pesan) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('desa::desa.kontak.subjek_email', ['subjek' => $this->subjek]),
            replyTo: [new Address($this->email, $this->nama)],
        );
    }

    public function content(): Content
    {
        return new Content(text: 'desa::mail.kontak');
    }
}
