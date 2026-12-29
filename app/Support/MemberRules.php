<?php

namespace App\Support;

use App\Models\Member;
use Illuminate\Validation\Rule;

/**
 * Aturan validasi data anggota yang dipakai bersama oleh form dan impor.
 */
class MemberRules
{
    /**
     * @return array<string, mixed>
     */
    public static function rules(?int $abaikanId = null): array
    {
        $nikUnik = Rule::unique('members', 'nik');
        if ($abaikanId) {
            $nikUnik->ignore($abaikanId);
        }

        return [
            'nik' => ['required', 'digits:16', $nikUnik],
            'nama' => ['required', 'string', 'max:120'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['required', Rule::in(array_keys(Member::daftarJenisKelamin()))],
            'alamat' => ['nullable', 'string', 'max:500'],
            'rt' => ['nullable', 'string', 'max:5', 'regex:/^[0-9]+$/'],
            'rw' => ['nullable', 'string', 'max:5', 'regex:/^[0-9]+$/'],
            'desa' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'pekerjaan' => ['nullable', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
            'tanggal_masuk' => ['required', 'date'],
            'status' => ['required', Rule::in(array_keys(Member::daftarStatus()))],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function pesan(): array
    {
        return [
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus tepat 16 digit angka.',
            'nik.unique' => 'NIK sudah terdaftar sebagai anggota lain.',
            'nama.required' => 'Nama lengkap wajib diisi.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.in' => 'Jenis kelamin harus L atau P.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh di masa depan.',
            'tanggal_masuk.required' => 'Tanggal masuk wajib diisi.',
            'tanggal_masuk.date' => 'Tanggal masuk tidak valid.',
            'status.required' => 'Status keanggotaan wajib dipilih.',
            'status.in' => 'Status harus aktif, nonaktif, atau keluar.',
            'rt.regex' => 'RT hanya boleh berisi angka.',
            'rw.regex' => 'RW hanya boleh berisi angka.',
            'no_hp.regex' => 'Nomor HP hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
            'foto.image' => 'Foto harus berupa gambar.',
            'foto.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function atribut(): array
    {
        return [
            'nik' => 'NIK',
            'nama' => 'nama lengkap',
            'tempat_lahir' => 'tempat lahir',
            'tanggal_lahir' => 'tanggal lahir',
            'jenis_kelamin' => 'jenis kelamin',
            'alamat' => 'alamat',
            'rt' => 'RT',
            'rw' => 'RW',
            'desa' => 'desa',
            'kecamatan' => 'kecamatan',
            'pekerjaan' => 'pekerjaan',
            'no_hp' => 'nomor HP',
            'tanggal_masuk' => 'tanggal masuk',
            'status' => 'status',
            'foto' => 'foto',
            'catatan' => 'catatan',
        ];
    }
}
