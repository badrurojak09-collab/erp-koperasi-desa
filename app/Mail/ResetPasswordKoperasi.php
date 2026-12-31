<?php

namespace App\Mail;

use App\Support\Pengaturan;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ResetPasswordKoperasi extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $token,
        public string $email,
        public string $nama = '',
    ) {}

    public function envelope(): Envelope
    {
        $koperasi = (string) Pengaturan::get('nama_koperasi', 'Koperasi');

        return new Envelope(
            from: new Address(
                (string) config('mail.from.address'),
                (string) config('mail.from.name'),
            ),
            subject: 'Reset Kata Sandi '.$koperasi,
        );
    }

    public function content(): Content
    {
        $koperasi = (string) Pengaturan::get('nama_koperasi', 'Koperasi');

        return new Content(
            view: 'emails.reset-password',
            with: [
                'nama' => $this->nama ?: 'Pengguna',
                'namaKoperasi' => $koperasi,
                'urlReset' => route('password.reset', ['token' => $this->token, 'email' => $this->email]),
                'menitBerlaku' => (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60),
            ],
        );
    }
}
