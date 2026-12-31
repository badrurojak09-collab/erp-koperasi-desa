<?php

namespace App\Http\Controllers;

use App\Services\NotifikasiService;
use App\Support\ActivityLogger;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingWaController extends Controller
{
    public function index(): View
    {
        return view('settings.whatsapp', [
            'koperasi' => Pengaturan::semua(),
            'jenisOptions' => NotifikasiService::daftarJenis(),
            'placeholders' => NotifikasiService::daftarPlaceholder(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $aturan = [
            'wa_nomor_koperasi' => ['nullable', 'string', 'max:30'],
        ];
        foreach (array_keys(NotifikasiService::daftarJenis()) as $jenis) {
            $aturan['wa_aktif_'.$jenis] = ['nullable', 'boolean'];
            $aturan['wa_template_'.$jenis] = ['required', 'string', 'max:1000'];
        }

        $pesan = [
            'wa_template_*.required' => 'Template pesan wajib diisi untuk semua kejadian.',
            'wa_template_*.max' => 'Template pesan maksimal 1000 karakter.',
            'wa_nomor_koperasi.max' => 'Nomor WhatsApp koperasi maksimal 30 karakter.',
        ];

        $data = $request->validate($aturan, $pesan);

        $nilai = [
            'wa_nomor_koperasi' => trim((string) ($data['wa_nomor_koperasi'] ?? '')),
        ];

        foreach (array_keys(NotifikasiService::daftarJenis()) as $jenis) {
            $template = trim((string) $data['wa_template_'.$jenis]);
            if ($template === '') {
                throw ValidationException::withMessages(['wa_template_'.$jenis => 'Template pesan tidak boleh kosong.']);
            }

            $nilai['wa_aktif_'.$jenis] = $request->boolean('wa_aktif_'.$jenis) ? '1' : '0';
            $nilai['wa_template_'.$jenis] = $template;
        }

        Pengaturan::setBanyak($nilai);

        ActivityLogger::catat('ubah_wa', 'Memperbarui pengaturan dan template notifikasi WhatsApp', null, null, 'pengaturan');

        return redirect()->route('settings.wa.index')->with('status', 'Pengaturan WhatsApp berhasil disimpan.');
    }
}
