<?php

namespace App\Http\Controllers;

use App\Models\LetterType;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LetterTypeController extends Controller
{
    public function index(): View
    {
        LetterType::pastikanDefault();

        return view('letters.types.index', [
            'jenis' => LetterType::withCount(['suratKeluar', 'suratMasuk'])->orderBy('nama')->get(),
        ]);
    }

    public function edit(LetterType $jenis): View
    {
        return view('letters.types.edit', ['jenis' => $jenis]);
    }

    public function store(Request $request): RedirectResponse
    {
        LetterType::pastikanDefault();
        $data = $this->validasi($request);
        $data['kode'] = $this->kodeUnik($data['kode'] ?? '', $data['nama']);
        $data['aktif'] = $request->has('aktif') ? $request->boolean('aktif') : true;

        $jenis = LetterType::create($data);
        ActivityLogger::catat('tambah_jenis_surat', 'Menambah jenis surat '.$jenis->nama, $jenis);

        return redirect()->route('letters.types.index')->with('status', 'Jenis surat '.$jenis->nama.' berhasil ditambahkan.');
    }

    public function update(Request $request, LetterType $jenis): RedirectResponse
    {
        $data = $this->validasi($request, $jenis);
        if (blank($data['kode'] ?? null)) {
            $data['kode'] = $jenis->kode;
        }
        if ($data['kode'] !== $jenis->kode && ($jenis->suratKeluar()->exists() || $jenis->suratMasuk()->exists())) {
            throw ValidationException::withMessages(['umum' => 'Kode jenis surat tidak dapat diubah karena sudah dipakai oleh surat.']);
        }
        $data['aktif'] = $request->has('aktif') ? $request->boolean('aktif') : false;
        $jenis->update($data);
        ActivityLogger::catat('ubah_jenis_surat', 'Mengubah jenis surat '.$jenis->nama, $jenis);

        return redirect()->route('letters.types.index')->with('status', 'Jenis surat '.$jenis->nama.' berhasil diperbarui.');
    }

    public function destroy(LetterType $jenis): RedirectResponse
    {
        if ($jenis->suratKeluar()->exists() || $jenis->suratMasuk()->exists()) {
            throw ValidationException::withMessages(['umum' => 'Jenis surat '.$jenis->nama.' masih dipakai oleh surat dan tidak dapat dihapus.']);
        }

        $nama = $jenis->nama;
        $jenis->delete();
        ActivityLogger::catat('hapus_jenis_surat', 'Menghapus jenis surat '.$nama, null, null, 'persuratan');

        return redirect()->route('letters.types.index')->with('status', 'Jenis surat '.$nama.' berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validasi(Request $request, ?LetterType $jenis = null): array
    {
        $data = $request->validate([
            'kode' => ['nullable', 'string', 'max:50', 'regex:/^[a-z0-9_\-]+$/', Rule::unique('letter_types', 'kode')->ignore($jenis?->id)],
            'nama' => ['required', 'string', 'max:100'],
            'kode_klasifikasi' => ['nullable', 'string', 'max:30'],
            'aktif' => ['nullable', 'boolean'],
        ], [
            'kode.regex' => 'Kode jenis hanya boleh huruf kecil, angka, garis bawah, atau tanda hubung.',
            'kode.unique' => 'Kode jenis surat sudah dipakai.',
            'kode.max' => 'Kode jenis maksimal 50 karakter.',
            'nama.required' => 'Nama jenis surat wajib diisi.',
            'nama.max' => 'Nama jenis surat maksimal 100 karakter.',
            'kode_klasifikasi.max' => 'Kode klasifikasi maksimal 30 karakter.',
            'aktif.boolean' => 'Status aktif tidak valid.',
        ], [
            'kode' => 'kode jenis', 'nama' => 'nama jenis surat', 'kode_klasifikasi' => 'kode klasifikasi', 'aktif' => 'status aktif',
        ]);

        $data['kode'] = isset($data['kode']) ? strtolower(trim((string) $data['kode'])) : null;
        $data['nama'] = trim((string) $data['nama']);
        $data['kode_klasifikasi'] = filled($data['kode_klasifikasi'] ?? null) ? trim((string) $data['kode_klasifikasi']) : null;

        return $data;
    }

    protected function kodeUnik(string $kode, string $nama): string
    {
        $dasar = $kode !== '' ? strtolower($kode) : (Str::slug($nama, '_') ?: 'jenis');
        $dasar = substr($dasar, 0, 45);
        $calon = $dasar;
        $i = 2;
        while (LetterType::where('kode', $calon)->exists()) {
            $calon = $dasar.'_'.$i;
            $i++;
        }

        return $calon;
    }
}
