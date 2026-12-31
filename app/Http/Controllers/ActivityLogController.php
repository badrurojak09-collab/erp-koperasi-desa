<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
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
     * @return array<string, mixed>
     */
    protected function filter(Request $request): array
    {
        $modul = (string) $request->query('modul', '');

        return [
            'q' => trim((string) $request->query('q', '')),
            'dari' => (string) $request->query('dari', ''),
            'sampai' => (string) $request->query('sampai', ''),
            'pengguna' => (int) $request->query('pengguna', 0),
            'modul' => array_key_exists($modul, ActivityLogger::daftarModul()) ? $modul : '',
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
