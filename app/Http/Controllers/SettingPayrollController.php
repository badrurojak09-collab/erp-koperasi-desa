<?php

namespace App\Http\Controllers;

use App\Models\SalaryComponent;
use App\Support\ActivityLogger;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingPayrollController extends Controller
{
    public function index(): View
    {
        SalaryComponent::pastikanDefault();

        return view('settings.payroll', [
            'koperasi' => Pengaturan::semua(),
            'komponen' => SalaryComponent::query()->orderBy('urutan')->orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        SalaryComponent::pastikanDefault();

        $request->validate([
            'gaji_pokok_default' => ['nullable', 'numeric', 'min:0'],
            'gaji_tunjangan_jabatan_default' => ['nullable', 'numeric', 'min:0'],
            'gaji_tunjangan_transport_default' => ['nullable', 'numeric', 'min:0'],
            'gaji_tunjangan_komunikasi_default' => ['nullable', 'numeric', 'min:0'],
            'gaji_potongan_bpjs_default' => ['nullable', 'numeric', 'min:0'],
            'gaji_potongan_koperasi_default' => ['nullable', 'numeric', 'min:0'],
            'gaji_judul_slip' => ['nullable', 'string', 'max:100'],
            'gaji_judul_rekap' => ['nullable', 'string', 'max:100'],
            'gaji_bendahara_nama' => ['nullable', 'string', 'max:120'],
            'gaji_ketua_nama' => ['nullable', 'string', 'max:120'],
        ], [
            'gaji_pokok_default.numeric' => 'Gaji pokok default harus berupa angka.',
            'gaji_pokok_default.min' => 'Gaji pokok default tidak boleh negatif.',
            'gaji_tunjangan_jabatan_default.numeric' => 'Tunjangan jabatan default harus berupa angka.',
            'gaji_tunjangan_jabatan_default.min' => 'Tunjangan jabatan default tidak boleh negatif.',
            'gaji_tunjangan_transport_default.numeric' => 'Tunjangan transport default harus berupa angka.',
            'gaji_tunjangan_transport_default.min' => 'Tunjangan transport default tidak boleh negatif.',
            'gaji_tunjangan_komunikasi_default.numeric' => 'Tunjangan komunikasi default harus berupa angka.',
            'gaji_tunjangan_komunikasi_default.min' => 'Tunjangan komunikasi default tidak boleh negatif.',
            'gaji_potongan_bpjs_default.numeric' => 'Potongan BPJS default harus berupa angka.',
            'gaji_potongan_bpjs_default.min' => 'Potongan BPJS default tidak boleh negatif.',
            'gaji_potongan_koperasi_default.numeric' => 'Potongan koperasi default harus berupa angka.',
            'gaji_potongan_koperasi_default.min' => 'Potongan koperasi default tidak boleh negatif.',
            'gaji_judul_slip.max' => 'Judul slip gaji maksimal 100 karakter.',
            'gaji_judul_rekap.max' => 'Judul rekap gaji maksimal 100 karakter.',
        ], [
            'gaji_pokok_default' => 'gaji pokok default',
            'gaji_tunjangan_jabatan_default' => 'tunjangan jabatan default',
            'gaji_tunjangan_transport_default' => 'tunjangan transport default',
            'gaji_tunjangan_komunikasi_default' => 'tunjangan komunikasi default',
            'gaji_potongan_bpjs_default' => 'potongan BPJS default',
            'gaji_potongan_koperasi_default' => 'potongan koperasi default',
            'gaji_judul_slip' => 'judul slip gaji',
            'gaji_judul_rekap' => 'judul rekap gaji',
            'gaji_bendahara_nama' => 'nama bendahara penandatangan',
            'gaji_ketua_nama' => 'nama ketua penandatangan',
        ]);

        $angkaKey = [
            'gaji_pokok_default',
            'gaji_tunjangan_jabatan_default',
            'gaji_tunjangan_transport_default',
            'gaji_tunjangan_komunikasi_default',
            'gaji_potongan_bpjs_default',
            'gaji_potongan_koperasi_default',
        ];
        $simpan = [];

        foreach ($angkaKey as $key) {
            if ($request->has($key) && $request->input($key) !== null && $request->input($key) !== '') {
                $simpan[$key] = (string) round((float) $request->input($key), 2);
            }
        }

        if ($request->has('gaji_judul_slip')) {
            $judul = trim((string) $request->input('gaji_judul_slip'));
            if ($judul !== '') {
                $simpan['gaji_judul_slip'] = $judul;
            }
        }
        if ($request->has('gaji_judul_rekap')) {
            $judul = trim((string) $request->input('gaji_judul_rekap'));
            if ($judul !== '') {
                $simpan['gaji_judul_rekap'] = $judul;
            }
        }
        if ($request->has('gaji_bendahara_nama')) {
            $simpan['gaji_bendahara_nama'] = trim((string) $request->input('gaji_bendahara_nama'));
        }
        if ($request->has('gaji_ketua_nama')) {
            $simpan['gaji_ketua_nama'] = trim((string) $request->input('gaji_ketua_nama'));
        }

        if ($simpan !== []) {
            Pengaturan::setBanyak($simpan);
        }

        $peta = [
            'tunjangan_jabatan' => 'gaji_tunjangan_jabatan_default',
            'tunjangan_transport' => 'gaji_tunjangan_transport_default',
            'tunjangan_komunikasi' => 'gaji_tunjangan_komunikasi_default',
            'bpjs_kesehatan' => 'gaji_potongan_bpjs_default',
            'potongan_koperasi' => 'gaji_potongan_koperasi_default',
        ];
        foreach ($peta as $kode => $setting) {
            if (isset($simpan[$setting])) {
                SalaryComponent::query()->where('kode', $kode)->update([
                    'nominal_default' => round((float) $simpan[$setting], 2),
                ]);
            }
        }

        ActivityLogger::catat('ubah_pengaturan_penggajian', 'Memperbarui pengaturan penggajian', null, null, 'penggajian');

        return redirect()->route('settings.payroll.index')->with('status', 'Pengaturan penggajian berhasil disimpan.');
    }
}
