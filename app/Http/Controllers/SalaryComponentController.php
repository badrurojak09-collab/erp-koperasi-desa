<?php

namespace App\Http\Controllers;

use App\Models\SalaryComponent;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SalaryComponentController extends Controller
{
    public function index(): View
    {
        SalaryComponent::pastikanDefault();

        return view('payroll.components.index', [
            'komponen' => SalaryComponent::withCount('employeeComponents')->orderBy('urutan')->orderBy('nama')->get(),
        ]);
    }

    public function edit(SalaryComponent $komponen): View
    {
        return view('payroll.components.edit', ['komponen' => $komponen]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $data['kode'] = $this->kodeUnik($data['kode'] ?? '', $data['nama']);
        $data['aktif'] = $request->has('aktif') ? $request->boolean('aktif') : true;
        $data['nominal_default'] = round((float) ($data['nominal_default'] ?? 0), 2);
        $data['urutan'] = (int) ($data['urutan'] ?? 0);

        $komponen = SalaryComponent::create($data);
        ActivityLogger::catat('tambah_komponen_gaji', 'Menambah komponen gaji '.$komponen->nama, $komponen);

        return redirect()->route('payroll.components.index')->with('status', 'Komponen gaji '.$komponen->nama.' berhasil ditambahkan.');
    }

    public function update(Request $request, SalaryComponent $komponen): RedirectResponse
    {
        $data = $this->validasi($request);
        if (blank($data['kode'] ?? null)) {
            $data['kode'] = $komponen->kode;
        } else {
            $data['kode'] = $this->kodeUnik($data['kode'], $data['nama'], $komponen);
        }
        $data['aktif'] = $request->has('aktif') ? $request->boolean('aktif') : true;
        $data['nominal_default'] = round((float) ($data['nominal_default'] ?? 0), 2);
        $data['urutan'] = (int) ($data['urutan'] ?? 0);

        $komponen->update($data);
        ActivityLogger::catat('ubah_komponen_gaji', 'Mengubah komponen gaji '.$komponen->nama, $komponen);

        return redirect()->route('payroll.components.index')->with('status', 'Komponen gaji '.$komponen->nama.' berhasil diperbarui.');
    }

    public function destroy(SalaryComponent $komponen): RedirectResponse
    {
        if ($komponen->employeeComponents()->exists()) {
            throw ValidationException::withMessages([
                'komponen' => 'Komponen gaji sudah dipakai pegawai dan tidak dapat dihapus. Nonaktifkan komponen bila tidak dipakai lagi.',
            ]);
        }

        $nama = $komponen->nama;
        $komponen->delete();
        ActivityLogger::catat('hapus_komponen_gaji', 'Menghapus komponen gaji '.$nama);

        return redirect()->route('payroll.components.index')->with('status', 'Komponen gaji '.$nama.' berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validasi(Request $request): array
    {
        return $request->validate([
            'kode' => ['nullable', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:100'],
            'jenis' => ['required', Rule::in(array_keys(SalaryComponent::daftarJenis()))],
            'nominal_default' => ['nullable', 'numeric', 'min:0'],
            'aktif' => ['nullable', 'boolean'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'nama.required' => 'Nama komponen gaji wajib diisi.',
            'jenis.required' => 'Jenis komponen gaji wajib dipilih.',
            'nominal_default.numeric' => 'Nominal default harus berupa angka.',
            'nominal_default.min' => 'Nominal default tidak boleh negatif.',
        ], [
            'kode' => 'kode komponen',
            'nama' => 'nama komponen gaji',
            'jenis' => 'jenis komponen gaji',
            'nominal_default' => 'nominal default',
            'urutan' => 'urutan',
            'keterangan' => 'keterangan',
        ]);
    }

    protected function kodeUnik(string $kode, string $nama, ?SalaryComponent $komponen = null): string
    {
        $dasar = Str::slug($kode !== '' ? $kode : $nama, '_');
        if ($dasar === '') {
            $dasar = 'komponen';
        }
        $dasar = substr($dasar, 0, 45);
        $kodeJadi = $dasar;
        $urut = 2;

        while (SalaryComponent::query()->where('kode', $kodeJadi)->when($komponen, fn ($q) => $q->where('id', '!=', $komponen->id))->exists()) {
            $kodeJadi = $dasar.'_'.$urut;
            $urut++;
        }

        return $kodeJadi;
    }
}
