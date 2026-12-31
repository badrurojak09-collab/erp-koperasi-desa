<?php

namespace App\Http\Controllers;

use App\Services\OfficeInventoryService;
use App\Support\ActivityLogger;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingInventoryController extends Controller
{
    public function __construct(protected OfficeInventoryService $layanan) {}

    public function index(): View
    {
        $roles = config('akses.roles', []);
        $peranPenyetuju = $this->layanan->peranPenyetuju();

        return view('settings.inventory', [
            'koperasi' => Pengaturan::semua(),
            'roles' => $roles,
            'peranPenyetuju' => $peranPenyetuju,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'inventaris_prefix_barang' => ['nullable', 'string', 'max:30'],
            'inventaris_prefix_permintaan' => ['nullable', 'string', 'max:30'],
            'inventaris_prefix_penerimaan' => ['nullable', 'string', 'max:30'],
            'inventaris_prefix_pengeluaran' => ['nullable', 'string', 'max:30'],
            'inventaris_prefix_koreksi' => ['nullable', 'string', 'max:30'],
            'inventaris_penyetuju' => ['nullable'],
            'inventaris_judul_permintaan' => ['nullable', 'string', 'max:100'],
            'inventaris_judul_terima' => ['nullable', 'string', 'max:100'],
            'inventaris_judul_pengeluaran' => ['nullable', 'string', 'max:100'],
            'inventaris_judul_laporan_stok' => ['nullable', 'string', 'max:100'],
            'inventaris_judul_laporan_mutasi' => ['nullable', 'string', 'max:100'],
            'inventaris_bendahara_nama' => ['nullable', 'string', 'max:120'],
            'inventaris_ketua_nama' => ['nullable', 'string', 'max:120'],
        ], [
            'inventaris_prefix_barang.max' => 'Prefix kode barang maksimal 30 karakter.',
            'inventaris_prefix_permintaan.max' => 'Prefix nomor permintaan maksimal 30 karakter.',
            'inventaris_prefix_penerimaan.max' => 'Prefix nomor penerimaan maksimal 30 karakter.',
            'inventaris_prefix_pengeluaran.max' => 'Prefix nomor pengeluaran maksimal 30 karakter.',
            'inventaris_prefix_koreksi.max' => 'Prefix nomor koreksi maksimal 30 karakter.',
            'inventaris_judul_permintaan.max' => 'Judul bukti permintaan maksimal 100 karakter.',
            'inventaris_judul_terima.max' => 'Judul bukti terima maksimal 100 karakter.',
            'inventaris_judul_pengeluaran.max' => 'Judul bukti pengeluaran maksimal 100 karakter.',
            'inventaris_judul_laporan_stok.max' => 'Judul laporan stok maksimal 100 karakter.',
            'inventaris_judul_laporan_mutasi.max' => 'Judul laporan mutasi maksimal 100 karakter.',
            'inventaris_bendahara_nama.max' => 'Nama bendahara maksimal 120 karakter.',
            'inventaris_ketua_nama.max' => 'Nama ketua maksimal 120 karakter.',
        ]);

        $simpan = [];
        foreach (['inventaris_prefix_barang', 'inventaris_prefix_permintaan', 'inventaris_prefix_penerimaan', 'inventaris_prefix_pengeluaran', 'inventaris_prefix_koreksi'] as $key) {
            if ($request->has($key)) {
                $isi = trim((string) $request->input($key));
                $default = $this->layanan->prefixDefaults()[$key] ?? '';
                $simpan[$key] = $isi !== '' ? $isi : $default;
            }
        }

        if ($request->has('inventaris_penyetuju')) {
            $mentah = $request->input('inventaris_penyetuju');
            $daftar = is_array($mentah) ? $mentah : explode(',', (string) $mentah);
            $valid = array_keys(config('akses.roles', []));
            $peran = [];
            foreach ($daftar as $nilai) {
                $nilai = trim((string) $nilai);
                if ($nilai === '') {
                    continue;
                }
                if (! in_array($nilai, $valid, true)) {
                    throw ValidationException::withMessages(['inventaris_penyetuju' => 'Peran penyetuju tidak dikenal: '.$nilai.'.']);
                }
                if (! in_array($nilai, $peran, true)) {
                    $peran[] = $nilai;
                }
            }
            if ($peran === []) {
                throw ValidationException::withMessages(['inventaris_penyetuju' => 'Pilih minimal satu peran yang boleh menyetujui permintaan.']);
            }
            $simpan['inventaris_penyetuju'] = implode(',', $peran);
        }

        foreach (['inventaris_judul_permintaan', 'inventaris_judul_terima', 'inventaris_judul_pengeluaran', 'inventaris_judul_laporan_stok', 'inventaris_judul_laporan_mutasi'] as $key) {
            if ($request->has($key)) {
                $isi = trim((string) $request->input($key));
                if ($isi !== '') {
                    $simpan[$key] = $isi;
                }
            }
        }
        foreach (['inventaris_bendahara_nama', 'inventaris_ketua_nama'] as $key) {
            if ($request->has($key)) {
                $simpan[$key] = trim((string) $request->input($key));
            }
        }

        Pengaturan::setBanyak($simpan);
        ActivityLogger::catat('ubah_pengaturan_inventaris', 'Memperbarui pengaturan inventaris & permintaan barang kantor', null, null, 'inventaris');

        return redirect()->route('settings.inventory.index')->with('status', 'Pengaturan inventaris berhasil disimpan.');
    }
}
