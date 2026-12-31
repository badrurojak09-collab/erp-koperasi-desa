<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\SalaryHistory;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->only(['q', 'status', 'jabatan', 'unit']);
        $q = trim((string) ($filter['q'] ?? ''));

        $query = Employee::query()->with('user');

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('nama', 'like', '%'.$q.'%')
                    ->orWhere('nip', 'like', '%'.$q.'%')
                    ->orWhere('unit', 'like', '%'.$q.'%')
                    ->orWhere('no_hp', 'like', '%'.$q.'%')
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%'.$q.'%')->orWhere('email', 'like', '%'.$q.'%'));
            });
        }
        if (! empty($filter['status']) && array_key_exists($filter['status'], Employee::daftarStatus())) {
            $query->where('status', $filter['status']);
        }
        if (! empty($filter['jabatan']) && array_key_exists($filter['jabatan'], Employee::daftarJabatan())) {
            $query->where('jabatan', $filter['jabatan']);
        }
        if (! empty($filter['unit'])) {
            $query->where('unit', $filter['unit']);
        }

        $daftarUnit = Employee::query()->whereNotNull('unit')->where('unit', '!=', '')->distinct()->orderBy('unit')->pluck('unit');

        return view('payroll.employees.index', [
            'pegawai' => $query->orderBy('nama')->paginate(10)->withQueryString(),
            'filter' => $filter,
            'daftarUnit' => $daftarUnit,
            'ringkasan' => [
                'total' => Employee::count(),
                'aktif' => Employee::where('status', 'aktif')->count(),
                'nonaktif' => Employee::where('status', 'nonaktif')->count(),
                'gaji_pokok' => (float) Employee::where('status', 'aktif')->sum('gaji_pokok'),
            ],
        ]);
    }

    public function create(): View
    {
        return view('payroll.employees.form', [
            'pegawai' => new Employee([
                'tanggal_masuk' => now()->toDateString(),
                'status' => 'aktif',
                'jabatan' => 'karyawan',
                'gaji_pokok' => Pengaturan::angka('gaji_pokok_default') ?: (float) config('koperasi.default.gaji_pokok_default', 0),
            ]),
            'daftarPengguna' => $this->daftarPengguna(),
            'mode' => 'tambah',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $data['user_id'] = $data['user_id'] ?? null;

        if ($data['user_id']) {
            $user = User::find($data['user_id']);
            if (blank($data['nama'] ?? null) && $user) {
                $data['nama'] = $user->name;
            }
        }

        if (blank($data['nama'] ?? null)) {
            throw ValidationException::withMessages(['nama' => 'Nama pegawai wajib diisi.']);
        }

        $pegawai = DB::transaction(function () use ($data) {
            $pegawai = Employee::create($data);
            SalaryHistory::create([
                'employee_id' => $pegawai->id,
                'tanggal' => now()->toDateString(),
                'gaji_pokok_lama' => 0,
                'gaji_pokok_baru' => $pegawai->gaji_pokok,
                'komponen_lama' => [],
                'komponen_baru' => [],
                'keterangan' => 'Gaji awal saat pegawai ditambahkan',
                'created_by' => auth()->id(),
            ]);

            return $pegawai;
        });

        ActivityLogger::catat('tambah_pegawai', 'Menambah pegawai '.$pegawai->nama.' ('.$pegawai->jabatanLabel().')', $pegawai);

        return redirect()->route('payroll.employees.show', $pegawai)->with('status', 'Pegawai '.$pegawai->nama.' berhasil ditambahkan.');
    }

    public function show(Employee $pegawai): View
    {
        $pegawai->load(['user', 'components.master', 'salaryHistories.creator']);

        return view('payroll.employees.show', [
            'pegawai' => $pegawai,
            'riwayatGaji' => $pegawai->salaryHistories()->with('creator')->limit(20)->get(),
            'riwayatPenggajian' => $pegawai->payrollItems()->with('periode')->orderByDesc('id')->limit(12)->get(),
        ]);
    }

    public function edit(Employee $pegawai): View
    {
        return view('payroll.employees.form', [
            'pegawai' => $pegawai,
            'daftarPengguna' => $this->daftarPengguna($pegawai),
            'mode' => 'ubah',
        ]);
    }

    public function update(Request $request, Employee $pegawai): RedirectResponse
    {
        $data = $this->validasi($request, $pegawai);
        $data['user_id'] = $data['user_id'] ?? null;

        if ($data['user_id']) {
            $user = User::find($data['user_id']);
            if (blank($data['nama'] ?? null) && $user) {
                $data['nama'] = $user->name;
            }
        }
        if (blank($data['nama'] ?? null)) {
            $data['nama'] = $pegawai->nama;
        }

        DB::transaction(function () use ($pegawai, $data) {
            $lama = round((float) $pegawai->gaji_pokok, 2);
            $baru = round((float) $data['gaji_pokok'], 2);
            $komponen = $pegawai->components()->orderBy('id')->get()
                ->map(fn ($c) => ['nama' => $c->nama, 'jenis' => $c->jenis, 'nominal' => (float) $c->nominal])
                ->all();

            $pegawai->update($data);

            if (abs($lama - $baru) > 0.001) {
                SalaryHistory::create([
                    'employee_id' => $pegawai->id,
                    'tanggal' => now()->toDateString(),
                    'gaji_pokok_lama' => $lama,
                    'gaji_pokok_baru' => $baru,
                    'komponen_lama' => $komponen,
                    'komponen_baru' => $komponen,
                    'keterangan' => 'Perubahan gaji pokok pegawai',
                    'created_by' => auth()->id(),
                ]);
            }
        });

        ActivityLogger::catat('ubah_pegawai', 'Mengubah data pegawai '.$pegawai->nama, $pegawai);

        return redirect()->route('payroll.employees.show', $pegawai)->with('status', 'Data pegawai '.$pegawai->nama.' berhasil diperbarui.');
    }

    public function destroy(Employee $pegawai): RedirectResponse
    {
        if ($pegawai->payrollItems()->exists()) {
            throw ValidationException::withMessages([
                'pegawai' => 'Pegawai sudah memiliki riwayat penggajian dan tidak dapat dihapus. Ubah statusnya menjadi nonaktif.',
            ]);
        }

        $nama = $pegawai->nama;
        $pegawai->delete();
        ActivityLogger::catat('hapus_pegawai', 'Menghapus pegawai '.$nama);

        return redirect()->route('payroll.employees.index')->with('status', 'Pegawai '.$nama.' berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validasi(Request $request, ?Employee $pegawai = null): array
    {
        $data = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id', Rule::unique('employees', 'user_id')->ignore($pegawai?->id)],
            'nama' => ['nullable', 'string', 'max:150'],
            'nip' => ['nullable', 'string', 'max:50'],
            'jabatan' => ['required', Rule::in(array_keys(Employee::daftarJabatan()))],
            'unit' => ['nullable', 'string', 'max:120'],
            'tanggal_masuk' => ['required', 'date'],
            'tanggal_keluar' => ['nullable', 'date', 'after_or_equal:tanggal_masuk'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::in(array_keys(Employee::daftarStatus()))],
            'npwp' => ['nullable', 'string', 'max:30'],
            'bank_nama' => ['nullable', 'string', 'max:100'],
            'bank_rekening' => ['nullable', 'string', 'max:50'],
            'gaji_pokok' => ['required', 'numeric', 'gt:0'],
        ], [
            'user_id.unique' => 'Akun pengguna tersebut sudah tertaut ke pegawai lain.',
            'jabatan.required' => 'Jabatan wajib dipilih.',
            'tanggal_masuk.required' => 'Tanggal masuk wajib diisi.',
            'tanggal_keluar.after_or_equal' => 'Tanggal keluar tidak boleh sebelum tanggal masuk.',
            'status.required' => 'Status pegawai wajib dipilih.',
            'gaji_pokok.required' => 'Gaji pokok wajib diisi.',
            'gaji_pokok.gt' => 'Gaji pokok wajib lebih dari Rp 0.',
        ], [
            'user_id' => 'akun pengguna',
            'nama' => 'nama pegawai',
            'nip' => 'NIP',
            'jabatan' => 'jabatan',
            'unit' => 'unit/bagian',
            'tanggal_masuk' => 'tanggal masuk',
            'tanggal_keluar' => 'tanggal keluar',
            'no_hp' => 'nomor HP',
            'status' => 'status',
            'npwp' => 'NPWP',
            'bank_nama' => 'nama bank',
            'bank_rekening' => 'nomor rekening',
            'gaji_pokok' => 'gaji pokok',
        ]);

        $data['nama'] = blank($data['nama'] ?? null) ? null : trim((string) $data['nama']);
        $data['nip'] = blank($data['nip'] ?? null) ? null : trim((string) $data['nip']);
        $data['unit'] = blank($data['unit'] ?? null) ? null : trim((string) $data['unit']);
        $data['tanggal_keluar'] = blank($data['tanggal_keluar'] ?? null) ? null : $data['tanggal_keluar'];
        $data['no_hp'] = blank($data['no_hp'] ?? null) ? null : trim((string) $data['no_hp']);
        $data['npwp'] = blank($data['npwp'] ?? null) ? null : trim((string) $data['npwp']);
        $data['bank_nama'] = blank($data['bank_nama'] ?? null) ? null : trim((string) $data['bank_nama']);
        $data['bank_rekening'] = blank($data['bank_rekening'] ?? null) ? null : trim((string) $data['bank_rekening']);
        $data['gaji_pokok'] = round((float) $data['gaji_pokok'], 2);

        return $data;
    }

    protected function daftarPengguna(?Employee $pegawai = null)
    {
        $terpakai = Employee::query()->whereNotNull('user_id')->when($pegawai, fn ($q) => $q->where('id', '!=', $pegawai->id))->pluck('user_id');

        return User::query()->where('is_active', true)->whereNotIn('id', $terpakai)->orderBy('name')->get();
    }
}
