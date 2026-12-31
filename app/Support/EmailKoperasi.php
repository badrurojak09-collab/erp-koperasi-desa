<?php

namespace App\Support;

use App\Mail\EmailUji;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Konfigurasi email/SMTP dari halaman Pengaturan dan pengiriman email uji coba.
 */
class EmailKoperasi
{
    /**
     * Apakah SMTP sudah diatur cukup untuk mengirim email.
     */
    public static function aktif(): bool
    {
        $host = trim((string) Pengaturan::get('smtp_host', ''));
        $alamat = trim((string) Pengaturan::get('smtp_pengirim_alamat', ''));

        return $host !== '' && filter_var($alamat, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Terapkan pengaturan SMTP ke konfigurasi mail Laravel pada saat proses berjalan.
     */
    public static function konfigurasi(): bool
    {
        if (! static::aktif()) {
            return false;
        }

        $enkripsi = (string) Pengaturan::get('smtp_enkripsi', 'tls');
        $port = (int) (Pengaturan::get('smtp_port', 587) ?: 587);

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.scheme' => $enkripsi === 'ssl' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.host' => trim((string) Pengaturan::get('smtp_host', '')),
            'mail.mailers.smtp.port' => $port,
            'mail.mailers.smtp.username' => trim((string) Pengaturan::get('smtp_username', '')) ?: null,
            'mail.mailers.smtp.password' => (string) Pengaturan::get('smtp_password', '') ?: null,
            'mail.mailers.smtp.encryption' => $enkripsi === 'none' ? null : $enkripsi,
            'mail.from.address' => trim((string) Pengaturan::get('smtp_pengirim_alamat', '')),
            'mail.from.name' => trim((string) Pengaturan::get('smtp_pengirim_nama', '')) ?: (string) Pengaturan::get('nama_koperasi', 'Koperasi'),
        ]);

        return true;
    }

    /**
     * Kirim email uji coba ke alamat tujuan.
     */
    public static function kirimTes(string $tujuan): void
    {
        if (! static::konfigurasi()) {
            throw ValidationException::withMessages([
                'email' => 'Email/SMTP belum diatur lengkap. Isi Host SMTP dan alamat pengirim terlebih dahulu.',
            ]);
        }

        try {
            Mail::to($tujuan)->send(new EmailUji((string) Pengaturan::get('nama_koperasi', 'Koperasi')));
        } catch (Throwable $e) {
            throw ValidationException::withMessages([
                'email' => 'Email uji coba gagal dikirim: '.$e->getMessage(),
            ]);
        }
    }
}
