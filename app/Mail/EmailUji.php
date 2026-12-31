<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmailUji extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $namaKoperasi = 'Koperasi') {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                (string) config('mail.from.address'),
                (string) config('mail.from.name'),
            ),
            subject: 'Uji Coba Email '.$this->namaKoperasi,
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'Ini adalah email uji coba dari '.$this->namaKoperasi.'. Pengaturan email/SMTP berhasil terhubung.',
        );
    }
}
