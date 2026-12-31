<?php

namespace App\Http\Controllers;

use App\Support\ActivityLogger;
use App\Support\Akses;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingUserController extends Controller
{
    public function index(): View
    {
        return view('settings.users', [
            'koperasi' => Pengaturan::semua(),
            'semuaIzin' => config('akses.izin', []),
            'izinTerlindungi' => Akses::izinTerlindungi(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'users_password_min' => ['required', 'integer', 'min:6', 'max:32'],
            'users_session_idle_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'users_force_password_change' => ['nullable', 'boolean'],
            'users_protected_permissions' => ['nullable'],
        ], [
            'users_password_min.required' => 'Panjang minimum kata sandi wajib diisi.',
            'users_password_min.integer' => 'Panjang minimum kata sandi harus berupa angka.',
            'users_password_min.min' => 'Panjang minimum kata sandi minimal 6 karakter.',
            'users_password_min.max' => 'Panjang minimum kata sandi maksimal 32 karakter.',
            'users_session_idle_minutes.required' => 'Batas sesi menganggur wajib diisi.',
            'users_session_idle_minutes.integer' => 'Batas sesi menganggur harus berupa angka.',
            'users_session_idle_minutes.min' => 'Batas sesi menganggur tidak boleh negatif.',
            'users_session_idle_minutes.max' => 'Batas sesi menganggur maksimal 1440 menit.',
        ], [
            'users_password_min' => 'panjang minimum kata sandi',
            'users_session_idle_minutes' => 'sesi menganggur',
            'users_force_password_change' => 'paksa ganti sandi',
            'users_protected_permissions' => 'izin bawaan yang dilindungi',
        ]);

        $mentah = $request->input('users_protected_permissions', []);
        if (is_array($mentah)) {
            $daftar = $mentah;
        } else {
            $daftar = explode(',', (string) $mentah);
        }

        $izinValid = array_keys(config('akses.izin', []));
        $dilindungi = array_values(array_unique(array_intersect(array_map('trim', $daftar), $izinValid)));

        Pengaturan::setBanyak([
            'users_password_min' => (string) (int) $request->input('users_password_min'),
            'users_session_idle_minutes' => (string) (int) $request->input('users_session_idle_minutes'),
            'users_force_password_change' => $request->boolean('users_force_password_change') ? '1' : '0',
            'users_protected_permissions' => implode(',', $dilindungi),
        ]);

        ActivityLogger::catat('ubah_pengaturan_pengguna', 'Memperbarui pengaturan pengguna dan peran', null, null, 'pengguna');

        return redirect()->route('settings.users.index')->with('status', 'Pengaturan pengguna berhasil disimpan.');
    }
}
