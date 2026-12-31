<?php

namespace App\Http\Controllers;

use App\Support\ActivityLogger;
use App\Support\BackupService;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(protected BackupService $backup) {}

    public function index(): View
    {
        $daftar = $this->backup->daftar();

        return view('settings.backup', [
            'koperasi' => Pengaturan::semua(),
            'daftar' => $daftar,
            'totalUkuran' => array_sum(array_column($daftar, 'ukuran')),
            'formatUkuran' => fn (int $byte) => $this->backup->formatUkuran($byte),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'backup_aktif' => ['nullable', 'boolean'],
            'backup_jadwal' => ['required', Rule::in(['harian', 'mingguan'])],
            'backup_jumlah_simpan' => ['required', 'integer', 'between:1,30'],
        ], [
            'backup_jadwal.required' => 'Jadwal backup wajib dipilih.',
            'backup_jadwal.in' => 'Pilih jadwal harian atau mingguan.',
            'backup_jumlah_simpan.required' => 'Jumlah backup yang disimpan wajib diisi.',
            'backup_jumlah_simpan.integer' => 'Jumlah backup harus berupa angka.',
            'backup_jumlah_simpan.between' => 'Jumlah backup yang disimpan harus antara 1 dan 30 file.',
        ], [
            'backup_aktif' => 'status backup otomatis', 'backup_jadwal' => 'jadwal backup',
            'backup_jumlah_simpan' => 'jumlah backup yang disimpan',
        ]);

        Pengaturan::setBanyak([
            'backup_aktif' => $request->boolean('backup_aktif') ? '1' : '0',
            'backup_jadwal' => (string) $data['backup_jadwal'],
            'backup_jumlah_simpan' => (string) $data['backup_jumlah_simpan'],
        ]);

        $this->backup->pangkas();

        ActivityLogger::catat('ubah_pengaturan_backup', 'Memperbarui pengaturan backup database', null, null, 'pengaturan');

        return redirect()->route('settings.backup.index')->with('status', 'Pengaturan backup berhasil disimpan.');
    }

    public function store(Request $request): RedirectResponse
    {
        $nama = $this->backup->buat($request->user()->id);

        return redirect()->route('settings.backup.index')->with('status', 'Backup database '.$nama.' berhasil dibuat.');
    }

    public function download(string $nama): BinaryFileResponse
    {
        $path = $this->backup->path($nama);
        abort_if(! $path, 404, 'File backup tidak ditemukan.');

        return response()->download($path, basename($path), [
            'Content-Type' => 'application/sql; charset=UTF-8',
        ]);
    }

    public function destroy(Request $request, string $nama): RedirectResponse
    {
        $terhapus = $this->backup->hapus($nama, $request->user()->id);
        if (! $terhapus) {
            return back()->withErrors(['umum' => 'File backup tidak ditemukan atau gagal dihapus.']);
        }

        return redirect()->route('settings.backup.index')->with('status', 'Backup database '.basename($nama).' telah dihapus.');
    }
}
