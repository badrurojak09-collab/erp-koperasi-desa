<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeComponent;
use App\Models\SalaryComponent;
use App\Models\SalaryHistory;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EmployeeSalaryController extends Controller
{
    public function edit(Employee $pegawai): View
    {
        SalaryComponent::pastikanDefault();
        $pegawai->load(['components.master', 'salaryHistories.creator']);

        $master = SalaryComponent::query()->orderBy('urutan')->orderBy('nama')->get();
        $terpasang = $pegawai->components->whereNotNull('salary_component_id')->keyBy('salary_component_id');
        $manual = $pegawai->components->whereNull('salary_component_id')->values();

        return view('payroll.employees.salary', [
            'pegawai' => $pegawai,
            'master' => $master,
            'terpasang' => $terpasang,
            'manual' => $manual,
            'riwayatGaji' => $pegawai->salaryHistories()->with('creator')->limit(20)->get(),
        ]);
    }

    public function update(Request $request, Employee $pegawai): RedirectResponse
    {
        SalaryComponent::pastikanDefault();

        $data = $request->validate([
            'gaji_pokok' => ['required', 'numeric', 'gt:0'],
            'komponen' => ['nullable', 'array'],
            'komponen.*.aktif' => ['nullable', 'boolean'],
            'komponen.*.nominal' => ['nullable', 'numeric', 'min:0'],
            'manual' => ['nullable', 'array'],
            'manual.*.nama' => ['nullable', 'string', 'max:100'],
            'manual.*.jenis' => ['nullable', Rule::in(array_keys(SalaryComponent::daftarJenis()))],
            'manual.*.nominal' => ['nullable', 'numeric', 'min:0'],
            'manual.*.hapus' => ['nullable', 'boolean'],
            'manual_baru' => ['nullable', 'array'],
            'manual_baru.*.nama' => ['nullable', 'string', 'max:100'],
            'manual_baru.*.jenis' => ['nullable', Rule::in(array_keys(SalaryComponent::daftarJenis()))],
            'manual_baru.*.nominal' => ['nullable', 'numeric', 'min:0'],
        ], [
            'gaji_pokok.required' => 'Gaji pokok wajib diisi.',
            'gaji_pokok.gt' => 'Gaji pokok wajib lebih dari Rp 0.',
        ], [
            'gaji_pokok' => 'gaji pokok',
            'komponen.*.nominal' => 'nominal komponen',
            'manual.*.nama' => 'nama komponen manual',
            'manual.*.jenis' => 'jenis komponen manual',
            'manual.*.nominal' => 'nominal komponen manual',
            'manual_baru.*.nama' => 'nama komponen manual',
            'manual_baru.*.jenis' => 'jenis komponen manual',
            'manual_baru.*.nominal' => 'nominal komponen manual',
        ]);

        $gajiBaru = round((float) $data['gaji_pokok'], 2);
        if ($gajiBaru <= 0) {
            throw ValidationException::withMessages(['gaji_pokok' => 'Gaji pokok wajib lebih dari Rp 0.']);
        }

        DB::transaction(function () use ($request, $pegawai, $data, $gajiBaru) {
            $gajiLama = round((float) $pegawai->gaji_pokok, 2);
            $komponenLama = $this->snapshot($pegawai);

            $pegawai->update(['gaji_pokok' => $gajiBaru]);

            if ($request->has('komponen')) {
                foreach ((array) $data['komponen'] as $masterId => $baris) {
                    $master = SalaryComponent::find($masterId);
                    if (! $master) {
                        continue;
                    }
                    $aktif = ! empty($baris['aktif']);
                    if (! $aktif) {
                        EmployeeComponent::query()
                            ->where('employee_id', $pegawai->id)
                            ->where('salary_component_id', $master->id)
                            ->delete();

                        continue;
                    }
                    $nominal = round((float) ($baris['nominal'] ?? $master->nominal_default), 2);
                    EmployeeComponent::updateOrCreate(
                        ['employee_id' => $pegawai->id, 'salary_component_id' => $master->id],
                        ['nama' => $master->nama, 'jenis' => $master->jenis, 'nominal' => $nominal, 'aktif' => true],
                    );
                }
            }

            foreach ((array) ($data['manual'] ?? []) as $id => $baris) {
                $komponen = EmployeeComponent::query()
                    ->where('id', $id)
                    ->where('employee_id', $pegawai->id)
                    ->whereNull('salary_component_id')
                    ->first();
                if (! $komponen) {
                    if (! empty($baris['hapus'])) {
                        continue;
                    }
                    $namaBaru = trim((string) ($baris['nama'] ?? ''));
                    $nominalBaru = round((float) ($baris['nominal'] ?? 0), 2);
                    if ($namaBaru !== '' && $nominalBaru > 0) {
                        EmployeeComponent::create([
                            'employee_id' => $pegawai->id,
                            'salary_component_id' => null,
                            'nama' => $namaBaru,
                            'jenis' => $baris['jenis'] ?? 'tunjangan_tidak_tetap',
                            'nominal' => $nominalBaru,
                            'aktif' => true,
                        ]);
                    }

                    continue;
                }
                if (! empty($baris['hapus'])) {
                    $komponen->delete();

                    continue;
                }
                $nama = trim((string) ($baris['nama'] ?? $komponen->nama));
                $nominal = round((float) ($baris['nominal'] ?? $komponen->nominal), 2);
                if ($nama === '') {
                    $nama = $komponen->nama;
                }
                $komponen->update([
                    'nama' => $nama,
                    'jenis' => $baris['jenis'] ?? $komponen->jenis,
                    'nominal' => max(0, $nominal),
                ]);
            }

            foreach ((array) ($data['manual_baru'] ?? []) as $baris) {
                $nama = trim((string) ($baris['nama'] ?? ''));
                $nominal = round((float) ($baris['nominal'] ?? 0), 2);
                if ($nama === '' || $nominal <= 0) {
                    continue;
                }
                EmployeeComponent::create([
                    'employee_id' => $pegawai->id,
                    'salary_component_id' => null,
                    'nama' => $nama,
                    'jenis' => $baris['jenis'] ?? 'tunjangan_tidak_tetap',
                    'nominal' => $nominal,
                    'aktif' => true,
                ]);
            }

            $komponenBaru = $this->snapshot($pegawai);
            if (abs($gajiLama - $gajiBaru) > 0.001 || $komponenLama !== $komponenBaru) {
                SalaryHistory::create([
                    'employee_id' => $pegawai->id,
                    'tanggal' => now()->toDateString(),
                    'gaji_pokok_lama' => $gajiLama,
                    'gaji_pokok_baru' => $gajiBaru,
                    'komponen_lama' => $komponenLama,
                    'komponen_baru' => $komponenBaru,
                    'keterangan' => 'Perubahan gaji pokok dan/atau komponen gaji',
                    'created_by' => auth()->id(),
                ]);
            }
        });

        ActivityLogger::catat('ubah_gaji_pegawai', 'Memperbarui gaji dan komponen pegawai '.$pegawai->nama, $pegawai);

        return redirect()->route('payroll.employees.salary.edit', $pegawai)->with('status', 'Gaji dan komponen pegawai '.$pegawai->nama.' berhasil disimpan.');
    }

    /**
     * @return array<int, array{nama: string, jenis: string, nominal: float}>
     */
    protected function snapshot(Employee $pegawai): array
    {
        return $pegawai->components()->orderBy('id')->get()
            ->map(fn ($c) => ['nama' => $c->nama, 'jenis' => $c->jenis, 'nominal' => (float) $c->nominal])
            ->all();
    }
}
