<?php

namespace App\Http\Controllers;

use App\Models\LetterTemplate;
use App\Models\LetterType;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Pengaturan;
use App\Support\TeksSurat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingPersuratanController extends Controller
{
    public function index(): View
    {
        LetterType::pastikanDefault();
        LetterTemplate::pastikanDefault();

        return view('settings.persuratan', [
            'koperasi' => Pengaturan::semua(),
            'pengguna' => User::aktif()->orderBy('name')->get(),
            'jenis' => LetterType::orderBy('nama')->get(),
            'template' => LetterTemplate::orderBy('nama')->get(),
            'formatNomorDefault' => config('persuratan.format_nomor_surat'),
            'formatAgendaDefault' => config('persuratan.format_agenda_masuk'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        LetterType::pastikanDefault();
        LetterTemplate::pastikanDefault();

        $data = $request->validate([
            'format_nomor_surat' => ['required', 'string', 'max:100', function (string $attribute, mixed $value, \Closure $fail) {
                if (! str_contains((string) $value, '{nomor}') || ! str_contains((string) $value, '{tahun}')) {
                    $fail('Format nomor surat wajib memuat {nomor} dan {tahun}.');
                }
            }],
            'format_agenda_masuk' => ['required', 'string', 'max:100', function (string $attribute, mixed $value, \Closure $fail) {
                if (! str_contains((string) $value, '{nomor}') || ! str_contains((string) $value, '{tahun}')) {
                    $fail('Format agenda surat masuk wajib memuat {nomor} dan {tahun}.');
                }
            }],
            'surat_penandatangan_id' => ['nullable', 'exists:users,id'],
            'surat_penandatangan_jabatan' => ['required', 'string', 'max:120'],
            'surat_penandatangan_nip' => ['nullable', 'string', 'max:50'],
            'surat_kaki' => ['nullable', 'string', 'max:500'],

            'jenis' => ['nullable', 'array'],
            'jenis.*.nama' => ['required', 'string', 'max:100'],
            'jenis.*.kode_klasifikasi' => ['nullable', 'string', 'max:30'],
            'jenis.*.aktif' => ['nullable', 'boolean'],

            'template' => ['nullable', 'array'],
            'template.*.nama' => ['required', 'string', 'max:100'],
            'template.*.perihal' => ['nullable', 'string', 'max:255'],
            'template.*.jenis_kode' => ['nullable', 'string', 'max:50', Rule::exists('letter_types', 'kode')],
            'template.*.isi' => ['nullable', 'string'],
            'template.*.aktif' => ['nullable', 'boolean'],
        ], [
            'format_nomor_surat.required' => 'Format nomor surat keluar wajib diisi.',
            'format_agenda_masuk.required' => 'Format nomor agenda surat masuk wajib diisi.',
            'surat_penandatangan_id.exists' => 'Penandatangan default tidak dikenal.',
            'surat_penandatangan_jabatan.required' => 'Jabatan penandatangan default wajib diisi.',
            'surat_kaki.max' => 'Teks kaki surat maksimal 500 karakter.',
            'jenis.*.nama.required' => 'Nama jenis surat wajib diisi.',
            'template.*.nama.required' => 'Nama template wajib diisi.',
            'template.*.jenis_kode.exists' => 'Jenis surat template tidak dikenal.',
        ], [
            'format_nomor_surat' => 'format nomor surat keluar',
            'format_agenda_masuk' => 'format nomor agenda surat masuk',
            'surat_penandatangan_id' => 'penandatangan default',
            'surat_penandatangan_jabatan' => 'jabatan penandatangan default',
            'surat_penandatangan_nip' => 'NIP penandatangan default',
            'surat_kaki' => 'teks kaki surat',
        ]);

        Pengaturan::setBanyak([
            'format_nomor_surat' => trim((string) $data['format_nomor_surat']),
            'format_agenda_masuk' => trim((string) $data['format_agenda_masuk']),
            'surat_penandatangan_id' => (string) ($data['surat_penandatangan_id'] ?? ''),
            'surat_penandatangan_jabatan' => trim((string) $data['surat_penandatangan_jabatan']),
            'surat_penandatangan_nip' => trim((string) ($data['surat_penandatangan_nip'] ?? '')),
            'surat_kaki' => trim((string) ($data['surat_kaki'] ?? '')),
        ]);

        foreach ($data['jenis'] ?? [] as $id => $baris) {
            $jenis = LetterType::find($id);
            if (! $jenis) {
                continue;
            }
            $jenis->update([
                'nama' => trim((string) $baris['nama']),
                'kode_klasifikasi' => filled($baris['kode_klasifikasi'] ?? null) ? trim((string) $baris['kode_klasifikasi']) : null,
                'aktif' => array_key_exists('aktif', $baris) ? (bool) $baris['aktif'] : false,
            ]);
        }

        foreach ($data['template'] ?? [] as $id => $baris) {
            $template = LetterTemplate::find($id);
            if (! $template) {
                continue;
            }
            $template->update([
                'nama' => trim((string) $baris['nama']),
                'perihal' => filled($baris['perihal'] ?? null) ? trim((string) $baris['perihal']) : null,
                'jenis_kode' => filled($baris['jenis_kode'] ?? null) ? $baris['jenis_kode'] : null,
                'isi' => TeksSurat::bersihkan($baris['isi'] ?? ''),
                'aktif' => array_key_exists('aktif', $baris) ? (bool) $baris['aktif'] : false,
            ]);
        }

        ActivityLogger::catat('ubah_pengaturan_persuratan', 'Memperbarui pengaturan persuratan', null, null, 'persuratan');

        return redirect()->route('settings.persuratan.index')->with('status', 'Pengaturan persuratan berhasil disimpan.');
    }
}
