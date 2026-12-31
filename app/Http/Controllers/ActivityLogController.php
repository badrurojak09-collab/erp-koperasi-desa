<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $log = $this->query($request)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('logs.index', [
            'log' => $log,
            'pengguna' => User::query()->orderBy('name')->get(['id', 'name', 'role']),
            'modulOptions' => ActivityLogger::daftarModul(),
            'aksiOptions' => ActivityLog::query()->select('aksi')->distinct()->orderBy('aksi')->pluck('aksi'),
            'filter' => $this->filter($request),
            'total' => $this->query($request)->count(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->query($request)->with('user')->orderByDesc('created_at')->orderByDesc('id');
        $jumlah = (clone $query)->count();

        ActivityLogger::catat('ekspor_log', 'Mengekspor log aktivitas ('.$jumlah.' baris)', null, null, 'log');

        $nama = 'log-aktivitas-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Waktu', 'Pengguna', 'Peran', 'Aksi', 'Modul', 'Ringkasan']);
            foreach ($query->cursor() as $row) {
                fputcsv($out, [
                    $row->created_at?->format('Y-m-d H:i:s') ?? '',
                    $row->user?->name ?? 'Sistem',
                    $row->user?->roleLabel() ?? '-',
                    $row->aksi,
                    $row->modulLabel(),
                    $row->deskripsi,
                ]);
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Bersihkan log lama. Hanya super admin yang boleh menghapus.
     */
    public function destroy(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403, 'Hanya super admin yang dapat membersihkan log aktivitas.');

        $data = $request->validate([
            'sebelum' => ['nullable', 'date'],
        ], [
            'sebelum.date' => 'Tanggal batas harus berupa tanggal yang valid.',
        ], ['sebelum' => 'tanggal batas']);

        $query = ActivityLog::query();
        if (! empty($data['sebelum'])) {
            $query->whereDate('created_at', '<', $data['sebelum']);
        }

        $jumlah = $query->delete();

        ActivityLogger::catat(
            'bersihkan_log',
            'Membersihkan '.$jumlah.' log aktivitas'.(! empty($data['sebelum']) ? ' sebelum '.$data['sebelum'] : ''),
            null,
            $request->user()->id,
            'log',
        );

        return redirect()->route('logs.index')->with('status', $jumlah.' log aktivitas berhasil dibersihkan.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function filter(Request $request): array
    {
        $modul = (string) $request->query('modul', '');
        $aksi = trim((string) $request->query('aksi', ''));

        return [
            'q' => trim((string) $request->query('q', '')),
            'dari' => (string) $request->query('dari', ''),
            'sampai' => (string) $request->query('sampai', ''),
            'pengguna' => (int) $request->query('pengguna', 0),
            'modul' => array_key_exists($modul, ActivityLogger::daftarModul()) ? $modul : '',
            'aksi' => $aksi,
        ];
    }

    protected function query(Request $request): Builder
    {
        $f = $this->filter($request);

        return ActivityLog::query()
            ->when($f['dari'] !== '', fn (Builder $q) => $q->whereDate('created_at', '>=', $f['dari']))
            ->when($f['sampai'] !== '', fn (Builder $q) => $q->whereDate('created_at', '<=', $f['sampai']))
            ->when($f['pengguna'] > 0, fn (Builder $q) => $q->where('user_id', $f['pengguna']))
            ->when($f['modul'] !== '', fn (Builder $q) => $q->where('modul', $f['modul']))
            ->when($f['aksi'] !== '', fn (Builder $q) => $q->where('aksi', $f['aksi']))
            ->when($f['q'] !== '', function (Builder $q) use ($f) {
                $pola = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $f['q']).'%';
                $q->where(function (Builder $w) use ($pola) {
                    $w->where('deskripsi', 'like', $pola)
                        ->orWhere('aksi', 'like', $pola)
                        ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', $pola));
                });
            });
    }
}
