<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $jenis = (string) $request->query('jenis', '');
        if (! array_key_exists($jenis, Account::daftarJenis())) {
            $jenis = '';
        }

        $akun = Account::query()
            ->withCount('lines')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('kode', 'like', '%'.$q.'%')->orWhere('nama', 'like', '%'.$q.'%')))
            ->when($jenis !== '', fn ($query) => $query->where('jenis', $jenis))
            ->orderBy('kode')
            ->get()
            ->groupBy('jenis');

        return view('accounting.accounts.index', [
            'akunPerJenis' => $akun,
            'daftarJenis' => Account::daftarJenis(),
            'q' => $q,
            'jenis' => $jenis,
            'jumlah' => Account::count(),
        ]);
    }

    public function create(): View
    {
        return view('accounting.accounts.form', [
            'akun' => new Account(['saldo_normal' => 'debit', 'is_active' => true, 'jenis' => 'aset']),
            'daftarJenis' => Account::daftarJenis(),
            'daftarSaldo' => Account::daftarSaldoNormal(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $akun = Account::create($data);

        ActivityLogger::catat('tambah_akun', 'Menambah akun '.$akun->kode.' '.$akun->nama, $akun);

        return redirect()->route('accounting.accounts.index')->with('status', 'Akun '.$akun->kode.' berhasil ditambahkan.');
    }

    public function edit(Account $account): View
    {
        return view('accounting.accounts.form', [
            'akun' => $account,
            'daftarJenis' => Account::daftarJenis(),
            'daftarSaldo' => Account::daftarSaldoNormal(),
        ]);
    }

    public function update(Request $request, Account $account): RedirectResponse
    {
        $data = $this->validasi($request, $account);
        $account->update($data);

        ActivityLogger::catat('ubah_akun', 'Mengubah akun '.$account->kode.' '.$account->nama, $account);

        return redirect()->route('accounting.accounts.index')->with('status', 'Akun '.$account->kode.' berhasil diperbarui.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validasi(Request $request, ?Account $akun = null): array
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('accounts', 'kode')->ignore($akun?->id)],
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', Rule::in(array_keys(Account::daftarJenis()))],
            'saldo_normal' => ['required', Rule::in(array_keys(Account::daftarSaldoNormal()))],
            'is_kas' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'kode.required' => 'Kode akun wajib diisi.',
            'kode.unique' => 'Kode akun sudah dipakai.',
            'nama.required' => 'Nama akun wajib diisi.',
            'jenis.required' => 'Jenis akun wajib dipilih.',
            'jenis.in' => 'Jenis akun tidak dikenal.',
            'saldo_normal.required' => 'Saldo normal wajib dipilih.',
            'saldo_normal.in' => 'Saldo normal tidak dikenal.',
        ], [
            'kode' => 'kode akun',
            'nama' => 'nama akun',
            'jenis' => 'jenis akun',
            'saldo_normal' => 'saldo normal',
            'is_kas' => 'akun kas/bank',
            'is_active' => 'status aktif',
            'keterangan' => 'keterangan',
        ]);

        $data['is_kas'] = $request->boolean('is_kas');
        $data['is_active'] = $akun ? $request->boolean('is_active') : $request->boolean('is_active', true);
        $data['kode'] = trim($data['kode']);
        $data['nama'] = trim($data['nama']);

        return $data;
    }
}
