<?php

namespace App\Http\Controllers;

use App\Models\IncomingLetter;
use App\Models\OutgoingLetter;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LetterArchiveController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $this->filter($request);
        $semua = $this->arsip($filter);

        $halaman = LengthAwarePaginator::resolveCurrentPage('page');
        $perHalaman = 15;
        $arsip = new LengthAwarePaginator(
            $semua->forPage($halaman, $perHalaman)->values(),
            $semua->count(),
            $perHalaman,
            $halaman,
            ['path' => route('letters.archive.index'), 'query' => $request->query()],
        );

        return view('letters.archive.index', [
            'arsip' => $arsip,
            'filter' => $filter,
            'total' => $semua->count(),
            'tahunOptions' => $this->tahunOptions(),
            'statusOptions' => $this->statusOptions(),
            'ringkasan' => [
                'keluar' => $semua->where('jenis_arsip', 'keluar')->count(),
                'masuk' => $semua->where('jenis_arsip', 'masuk')->count(),
                'permanen' => $semua->where('arsip_permanen', true)->count(),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filter = $this->filter($request);
        $semua = $this->arsip($filter);
        ActivityLogger::catat('ekspor_arsip_surat', 'Mengekspor arsip surat ('.$semua->count().' baris)', null, null, 'persuratan');

        $nama = 'arsip-surat-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($semua) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Jenis Arsip', 'Nomor', 'Tanggal', 'Perihal', 'Pihak', 'Status', 'Arsip Permanen', 'Retensi Sampai', 'Berkas']);
            foreach ($semua as $baris) {
                fputcsv($out, [
                    $baris['jenis_label'],
                    $baris['nomor'],
                    $baris['tanggal']?->format('Y-m-d') ?? '',
                    $baris['perihal'],
                    $baris['pihak'],
                    $baris['status_label'],
                    $baris['arsip_permanen'] ? 'Ya' : 'Tidak',
                    $baris['retensi_sampai']?->format('Y-m-d') ?? '',
                    $baris['berkas_path'] ? ($baris['berkas_nama'] ?: basename($baris['berkas_path'])) : '',
                ]);
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function retention(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(['masuk', 'keluar'])],
            'id' => ['required', 'integer'],
            'arsip_permanen' => ['nullable', 'boolean'],
            'retensi_sampai' => ['nullable', 'date'],
        ], [
            'jenis.required' => 'Jenis arsip wajib dipilih.',
            'jenis.in' => 'Jenis arsip tidak dikenal.',
            'id.required' => 'Arsip tidak ditemukan.',
            'retensi_sampai.date' => 'Tanggal retensi tidak valid.',
        ], [
            'jenis' => 'jenis arsip', 'id' => 'arsip', 'arsip_permanen' => 'arsip permanen', 'retensi_sampai' => 'tanggal retensi',
        ]);

        $permanen = $request->boolean('arsip_permanen');
        $model = $data['jenis'] === 'keluar'
            ? OutgoingLetter::find($data['id'])
            : IncomingLetter::find($data['id']);

        if (! $model) {
            throw ValidationException::withMessages(['umum' => 'Data arsip surat tidak ditemukan.']);
        }

        $model->update([
            'arsip_permanen' => $permanen,
            'retensi_sampai' => $permanen ? null : ($data['retensi_sampai'] ?? null),
        ]);

        $nomor = $data['jenis'] === 'keluar' ? $model->nomor : $model->nomor_agenda;
        ActivityLogger::catat(
            'retensi_arsip',
            'Menandai arsip '.$nomor.' sebagai '.($permanen ? 'permanen' : 'retensi sampai '.($model->retensi_sampai?->format('d-m-Y') ?? '-')),
            $model,
        );

        return redirect()->back()->with('status', 'Ketentuan arsip '.$nomor.' berhasil disimpan.');
    }

    /**
     * @param  array{q: string, tahun: int, jenis: string, status: string}  $filter
     * @return Collection<int, array<string, mixed>>
     */
    protected function arsip(array $filter): Collection
    {
        $keluar = collect();
        if ($filter['jenis'] === '' || $filter['jenis'] === 'keluar') {
            $keluar = OutgoingLetter::query()
                ->with('jenisSurat')
                ->when($filter['tahun'] > 0, fn ($q) => $q->where('tahun', $filter['tahun']))
                ->when($filter['status'] !== '', fn ($q) => $q->where('status', $filter['status']))
                ->when($filter['q'] !== '', function ($q) use ($filter) {
                    $pola = '%'.str_replace(['%', '_'], ['\\\\%', '\\\\_'], $filter['q']).'%';
                    $q->where(function ($w) use ($pola) {
                        $w->where('nomor', 'like', $pola)
                            ->orWhere('perihal', 'like', $pola)
                            ->orWhere('tujuan', 'like', $pola)
                            ->orWhere('tembusan', 'like', $pola);
                    });
                })
                ->orderByDesc('tanggal_surat')->orderByDesc('id')
                ->get()
                ->map(fn (OutgoingLetter $s) => [
                    'jenis_arsip' => 'keluar',
                    'id' => $s->id,
                    'nomor' => $s->nomor,
                    'tanggal' => $s->tanggal_surat,
                    'tanggal_sort' => $s->tanggal_surat?->timestamp ?? 0,
                    'perihal' => $s->perihal,
                    'pihak' => $s->tujuan,
                    'status' => $s->status,
                    'status_label' => $s->statusLabel(),
                    'status_badge' => $s->statusBadge(),
                    'jenis_label' => 'Surat Keluar',
                    'tipe_label' => $s->jenisNama(),
                    'arsip_permanen' => (bool) $s->arsip_permanen,
                    'retensi_sampai' => $s->retensi_sampai,
                    'berkas_path' => $s->lampiran_path,
                    'berkas_nama' => $s->lampiran_nama,
                    'detail_url' => route('letters.outgoing.show', $s),
                    'print_url' => route('letters.outgoing.print', $s),
                    'unduh_url' => $s->lampiran_path ? route('letters.outgoing.attachment', $s) : null,
                    'edit_url' => route('letters.outgoing.edit', $s),
                ]);
        }

        $masuk = collect();
        if ($filter['jenis'] === '' || $filter['jenis'] === 'masuk') {
            $masuk = IncomingLetter::query()
                ->with('jenisSurat')
                ->when($filter['tahun'] > 0, fn ($q) => $q->where('tahun', $filter['tahun']))
                ->when($filter['status'] !== '', fn ($q) => $q->where('status_disposisi', $filter['status']))
                ->when($filter['q'] !== '', function ($q) use ($filter) {
                    $pola = '%'.str_replace(['%', '_'], ['\\\\%', '\\\\_'], $filter['q']).'%';
                    $q->where(function ($w) use ($pola) {
                        $w->where('nomor_agenda', 'like', $pola)
                            ->orWhere('nomor_surat', 'like', $pola)
                            ->orWhere('pengirim', 'like', $pola)
                            ->orWhere('perihal', 'like', $pola)
                            ->orWhere('ringkasan', 'like', $pola);
                    });
                })
                ->orderByDesc('tanggal_terima')->orderByDesc('id')
                ->get()
                ->map(fn (IncomingLetter $s) => [
                    'jenis_arsip' => 'masuk',
                    'id' => $s->id,
                    'nomor' => $s->nomor_agenda,
                    'tanggal' => $s->tanggal_terima,
                    'tanggal_sort' => $s->tanggal_terima?->timestamp ?? 0,
                    'perihal' => $s->perihal,
                    'pihak' => $s->pengirim,
                    'status' => $s->status_disposisi,
                    'status_label' => $s->statusLabel(),
                    'status_badge' => $s->statusBadge(),
                    'jenis_label' => 'Surat Masuk',
                    'tipe_label' => $s->jenisNama(),
                    'arsip_permanen' => (bool) $s->arsip_permanen,
                    'retensi_sampai' => $s->retensi_sampai,
                    'berkas_path' => $s->berkas_path,
                    'berkas_nama' => $s->berkas_nama,
                    'detail_url' => route('letters.incoming.show', $s),
                    'print_url' => null,
                    'unduh_url' => $s->berkas_path ? route('letters.incoming.attachment', $s) : null,
                    'edit_url' => route('letters.incoming.edit', $s),
                ]);
        }

        return $keluar->concat($masuk)->sortByDesc('tanggal_sort')->values();
    }

    /**
     * @return array{q: string, tahun: int, jenis: string, status: string}
     */
    protected function filter(Request $request): array
    {
        $jenis = (string) $request->query('jenis', '');
        $status = (string) $request->query('status', '');

        return [
            'q' => trim((string) $request->query('q', '')),
            'tahun' => (int) $request->query('tahun', 0),
            'jenis' => in_array($jenis, ['masuk', 'keluar'], true) ? $jenis : '',
            'status' => array_key_exists($status, $this->statusOptions()) && $status !== '' ? $status : '',
        ];
    }

    /**
     * @return array<int, int>
     */
    protected function tahunOptions(): array
    {
        return OutgoingLetter::query()->distinct()->pluck('tahun')
            ->merge(IncomingLetter::query()->distinct()->pluck('tahun'))
            ->merge([(int) now()->year])
            ->map(fn ($t) => (int) $t)->unique()->sortDesc()->values()->all();
    }

    /**
     * @return array<string, string>
     */
    protected function statusOptions(): array
    {
        return OutgoingLetter::daftarStatus() + IncomingLetter::daftarStatus();
    }
}
