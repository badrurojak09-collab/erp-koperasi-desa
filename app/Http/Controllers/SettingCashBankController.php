<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Services\CashBankService;
use App\Support\ActivityLogger;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingCashBankController extends Controller
{
    public function __construct(protected CashBankService $kas) {}

    public function index(): View
    {
        return view('settings.cashbank', [
            'koperasi' => Pengaturan::semua(),
            'akun' => $this->kas->daftarAkun(false, false),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'kas_akun_kas_default' => ['nullable'],
            'kas_akun_bank_default' => ['nullable'],
            'kas_format_nomor_transfer' => ['required', 'string', 'max:60'],
            'kas_judul_buku' => ['nullable', 'string', 'max:100'],
            'kas_judul_transfer' => ['nullable', 'string', 'max:100'],
            'kas_judul_rekonsiliasi' => ['nullable', 'string', 'max:100'],
            'kas_judul_arus_kas' => ['nullable', 'string', 'max:100'],
            'kas_bendahara_nama' => ['nullable', 'string', 'max:120'],
            'kas_ketua_nama' => ['nullable', 'string', 'max:120'],
        ], [
            'kas_format_nomor_transfer.required' => 'Format nomor bukti transfer wajib diisi.',
            'kas_format_nomor_transfer.max' => 'Format nomor bukti transfer maksimal 60 karakter.',
            'kas_judul_buku.max' => 'Judul dokumen buku kas maksimal 100 karakter.',
            'kas_judul_transfer.max' => 'Judul bukti transfer maksimal 100 karakter.',
            'kas_judul_rekonsiliasi.max' => 'Judul lembar rekonsiliasi maksimal 100 karakter.',
            'kas_judul_arus_kas.max' => 'Judul laporan arus kas maksimal 100 karakter.',
        ], [
            'kas_format_nomor_transfer' => 'format nomor bukti transfer',
            'kas_bendahara_nama' => 'nama bendahara',
            'kas_ketua_nama' => 'nama ketua',
        ]);

        $simpan = [
            'kas_format_nomor_transfer' => trim((string) $request->input('kas_format_nomor_transfer')),
        ];

        foreach (['kas_akun_kas_default', 'kas_akun_bank_default'] as $key) {
            $nilai = trim((string) $request->input($key, ''));
            if ($nilai !== '') {
                $akun = ctype_digit($nilai)
                    ? Account::query()->whereKey((int) $nilai)->where('is_kas', true)->first()
                    : Account::query()->where('kode', $nilai)->where('is_kas', true)->first();
                if (! $akun) {
                    throw ValidationException::withMessages([$key => 'Akun kas/bank yang dipilih tidak ditemukan.']);
                }
                $simpan[$key] = (string) $akun->id;
            } else {
                $simpan[$key] = '';
            }
        }

        foreach (['kas_judul_buku', 'kas_judul_transfer', 'kas_judul_rekonsiliasi', 'kas_judul_arus_kas'] as $key) {
            if ($request->has($key)) {
                $isi = trim((string) $request->input($key));
                if ($isi !== '') {
                    $simpan[$key] = $isi;
                }
            }
        }
        foreach (['kas_bendahara_nama', 'kas_ketua_nama'] as $key) {
            if ($request->has($key)) {
                $simpan[$key] = trim((string) $request->input($key));
            }
        }

        Pengaturan::setBanyak($simpan);
        ActivityLogger::catat('ubah_pengaturan_kas_bank', 'Memperbarui pengaturan buku kas & bank', null, null, 'kas_bank');

        return redirect()->route('settings.cashbank.index')->with('status', 'Pengaturan kas & bank berhasil disimpan.');
    }
}
