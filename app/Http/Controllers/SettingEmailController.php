<?php

namespace App\Http\Controllers;

use App\Support\ActivityLogger;
use App\Support\EmailKoperasi;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingEmailController extends Controller
{
    public function index(): View
    {
        return view('settings.email', [
            'koperasi' => Pengaturan::semua(),
            'smtpAktif' => EmailKoperasi::aktif(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'smtp_host' => ['nullable', 'string', 'max:150'],
            'smtp_port' => ['nullable', 'integer', 'between:1,65535'],
            'smtp_username' => ['nullable', 'string', 'max:150'],
            'smtp_password' => ['nullable', 'string', 'max:255'],
            'smtp_enkripsi' => ['required', Rule::in(['tls', 'ssl', 'none'])],
            'smtp_pengirim_alamat' => ['nullable', 'email', 'max:150'],
            'smtp_pengirim_nama' => ['nullable', 'string', 'max:150'],
        ], [
            'smtp_port.integer' => 'Port SMTP harus berupa angka.',
            'smtp_port.between' => 'Port SMTP harus antara 1 dan 65535.',
            'smtp_enkripsi.required' => 'Pilih enkripsi SMTP.',
            'smtp_enkripsi.in' => 'Pilihan enkripsi SMTP tidak dikenal.',
            'smtp_pengirim_alamat.email' => 'Format alamat pengirim tidak valid.',
        ], [
            'smtp_host' => 'host SMTP', 'smtp_port' => 'port SMTP', 'smtp_username' => 'nama pengguna SMTP',
            'smtp_password' => 'kata sandi SMTP', 'smtp_enkripsi' => 'enkripsi SMTP',
            'smtp_pengirim_alamat' => 'alamat pengirim', 'smtp_pengirim_nama' => 'nama pengirim',
        ]);

        $nilai = [
            'smtp_host' => trim((string) ($data['smtp_host'] ?? '')),
            'smtp_port' => (string) ($data['smtp_port'] ?? 587),
            'smtp_username' => trim((string) ($data['smtp_username'] ?? '')),
            'smtp_enkripsi' => (string) $data['smtp_enkripsi'],
            'smtp_pengirim_alamat' => trim((string) ($data['smtp_pengirim_alamat'] ?? '')),
            'smtp_pengirim_nama' => trim((string) ($data['smtp_pengirim_nama'] ?? '')),
        ];

        // Kata sandi yang dikosongkan berarti tetap memakai kata sandi lama.
        if (filled($data['smtp_password'] ?? null)) {
            $nilai['smtp_password'] = (string) $data['smtp_password'];
        }

        Pengaturan::setBanyak($nilai);

        ActivityLogger::catat('ubah_email', 'Memperbarui pengaturan email/SMTP', null, null, 'pengaturan');

        return redirect()->route('settings.email.index')->with('status', 'Pengaturan email/SMTP berhasil disimpan.');
    }

    public function kirimTes(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:150'],
        ], [
            'email.required' => 'Alamat email tujuan uji coba wajib diisi.',
            'email.email' => 'Format email tujuan tidak valid.',
        ], ['email' => 'email tujuan']);

        EmailKoperasi::kirimTes($data['email']);

        ActivityLogger::catat('tes_email', 'Mengirim email uji coba ke '.$data['email'], null, null, 'pengaturan');

        return back()->with('status', 'Email uji coba berhasil dikirim ke '.$data['email'].'.');
    }
}
