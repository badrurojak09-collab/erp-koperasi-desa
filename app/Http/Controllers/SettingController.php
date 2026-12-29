<?php

namespace App\Http\Controllers;

use App\Support\ActivityLogger;
use App\Support\Pengaturan;
use App\Support\UploadGambar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        return view('settings.index', [
            'koperasi' => Pengaturan::semua(),
            'temaOptions' => config('koperasi.tema'),
            'aksenOptions' => config('koperasi.aksen'),
            'grup' => config('koperasi.grup'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_koperasi' => ['required', 'string', 'max:150'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'desa' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kabupaten' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'string', 'max:10'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'badan_hukum_nama' => ['nullable', 'string', 'max:150'],
            'badan_hukum_nomor' => ['nullable', 'string', 'max:150'],
            'tanggal_berdiri' => ['nullable', 'date'],
            'ketua_nama' => ['nullable', 'string', 'max:100'],
            'bendahara_nama' => ['nullable', 'string', 'max:100'],
            'sekretaris_nama' => ['nullable', 'string', 'max:100'],

            'tahun_buku' => ['required', 'integer', 'between:2000,2100'],
            'periode_mulai' => ['required', 'date'],
            'periode_selesai' => ['required', 'date', 'after_or_equal:periode_mulai'],

            'simpanan_pokok' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'simpanan_wajib' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'bunga_pinjaman_default' => ['required', 'numeric', 'min:0', 'max:100'],
            'denda_keterlambatan_tipe' => ['nullable', Rule::in(['persen', 'nominal'])],
            'denda_keterlambatan_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'denda_keterlambatan_nominal' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'shu_jasa_anggota' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'shu_jasa_modal' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'shu_cadangan' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'shu_pengurus' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'shu_pegawai' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'shu_pembangunan' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'shu_sosial' => ['nullable', 'numeric', 'min:0', 'max:100'],

            'tema' => ['required', Rule::in(array_keys(config('koperasi.tema')))],
            'warna_aksen' => ['required', Rule::in(array_keys(config('koperasi.aksen')))],

            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'kop_surat' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'qris' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'nama_koperasi.required' => 'Nama koperasi wajib diisi.',
            'email.email' => 'Format email koperasi tidak valid.',
            'tahun_buku.required' => 'Tahun buku wajib diisi.',
            'tahun_buku.integer' => 'Tahun buku harus berupa angka tahun.',
            'tahun_buku.between' => 'Tahun buku harus antara 2000 dan 2100.',
            'periode_mulai.required' => 'Tanggal mulai periode wajib diisi.',
            'periode_selesai.required' => 'Tanggal selesai periode wajib diisi.',
            'periode_selesai.after_or_equal' => 'Tanggal selesai periode tidak boleh sebelum tanggal mulai.',
            'simpanan_pokok.required' => 'Tarif simpanan pokok wajib diisi.',
            'simpanan_pokok.numeric' => 'Tarif simpanan pokok harus berupa angka.',
            'simpanan_pokok.min' => 'Tarif simpanan pokok tidak boleh negatif.',
            'simpanan_wajib.required' => 'Tarif simpanan wajib wajib diisi.',
            'simpanan_wajib.numeric' => 'Tarif simpanan wajib harus berupa angka.',
            'simpanan_wajib.min' => 'Tarif simpanan wajib tidak boleh negatif.',
            'bunga_pinjaman_default.numeric' => 'Bunga pinjaman harus berupa angka.',
            'bunga_pinjaman_default.min' => 'Bunga pinjaman tidak boleh negatif.',
            'bunga_pinjaman_default.max' => 'Bunga pinjaman maksimal 100 persen.',
            'denda_keterlambatan_persen.numeric' => 'Denda keterlambatan harus berupa angka.',
            'denda_keterlambatan_persen.min' => 'Denda keterlambatan tidak boleh negatif.',
            'denda_keterlambatan_persen.max' => 'Denda keterlambatan maksimal 100 persen.',
            'denda_keterlambatan_tipe.in' => 'Cara hitung denda tidak dikenal.',
            'denda_keterlambatan_nominal.numeric' => 'Denda nominal harus berupa angka.',
            'denda_keterlambatan_nominal.min' => 'Denda nominal tidak boleh negatif.',
            'shu_*.numeric' => 'Persentase SHU harus berupa angka.',
            'shu_*.max' => 'Persentase SHU maksimal 100.',
            'tema.in' => 'Pilihan tema tidak dikenal.',
            'warna_aksen.in' => 'Pilihan warna aksen tidak dikenal.',
            'logo.image' => 'Logo harus berupa gambar.',
            'logo.mimes' => 'Logo harus berformat JPG, PNG, atau WEBP.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
            'kop_surat.mimes' => 'Kop surat harus berformat JPG, PNG, atau WEBP.',
            'kop_surat.max' => 'Ukuran kop surat maksimal 2 MB.',
            'qris.mimes' => 'QRIS harus berformat JPG, PNG, atau WEBP.',
            'qris.max' => 'Ukuran QRIS maksimal 2 MB.',
        ], [
            'nama_koperasi' => 'nama koperasi',
            'tahun_buku' => 'tahun buku',
            'periode_mulai' => 'tanggal mulai periode',
            'periode_selesai' => 'tanggal selesai periode',
            'simpanan_pokok' => 'simpanan pokok',
            'simpanan_wajib' => 'simpanan wajib',
            'bunga_pinjaman_default' => 'bunga pinjaman default',
            'denda_keterlambatan_persen' => 'denda keterlambatan',
            'denda_keterlambatan_tipe' => 'cara hitung denda',
            'denda_keterlambatan_nominal' => 'denda nominal',
            'warna_aksen' => 'warna aksen',
            'kop_surat' => 'kop surat',
        ]);

        $kunciShu = ['shu_jasa_anggota', 'shu_jasa_modal', 'shu_cadangan', 'shu_pengurus', 'shu_pegawai', 'shu_pembangunan', 'shu_sosial'];
        $terisiShu = array_filter($kunciShu, fn ($k) => array_key_exists($k, $data) && $data[$k] !== null && $data[$k] !== '');
        if ($terisiShu !== []) {
            $totalShu = 0.0;
            foreach ($kunciShu as $k) {
                $totalShu += (float) ($data[$k] ?? 0);
            }
            if (abs($totalShu - 100) > 0.01) {
                throw ValidationException::withMessages([
                    'shu' => 'Total persentase pembagian SHU harus 100% (saat ini '.angka($totalShu, 2).'%).',
                ]);
            }
        }

        $nilai = [];
        foreach ($data as $key => $value) {
            if (in_array($key, ['logo', 'kop_surat', 'qris'], true)) {
                continue;
            }
            $nilai[$key] = $value === null ? null : (string) $value;
        }

        // Simpan / ganti / hapus berkas gambar.
        $berkas = [
            'logo' => ['key' => 'logo_path', 'hapus' => 'hapus_logo'],
            'kop_surat' => ['key' => 'kop_surat_path', 'hapus' => 'hapus_kop_surat'],
            'qris' => ['key' => 'qris_path', 'hapus' => 'hapus_qris'],
        ];

        foreach ($berkas as $input => $info) {
            if ($request->hasFile($input)) {
                UploadGambar::hapus(Pengaturan::get($info['key']));
                $nilai[$info['key']] = UploadGambar::simpan($request->file($input), 'kop');
            } elseif ($request->boolean($info['hapus'])) {
                UploadGambar::hapus(Pengaturan::get($info['key']));
                $nilai[$info['key']] = '';
            }
        }

        Pengaturan::setBanyak($nilai);

        ActivityLogger::catat('ubah_pengaturan', 'Memperbarui pengaturan koperasi');

        return redirect()->route('settings.index')->with('status', 'Pengaturan koperasi berhasil disimpan.');
    }
}
