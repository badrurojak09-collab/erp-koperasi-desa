<?php

namespace App\Http\Controllers;

use App\Models\OfficeItem;
use App\Services\OfficeInventoryService;
use App\Support\ActivityLogger;
use App\Support\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OfficeInventoryReportController extends Controller
{
    public function __construct(protected OfficeInventoryService $layanan) {}

    public function stock(Request $request): View
    {
        $filter = $this->filterStok($request);

        return view('inventory.reports.stock', array_merge($this->dataStok($filter), ['filter' => $filter]));
    }

    public function stockPrint(Request $request): View
    {
        $filter = $this->filterStok($request);
        $data = $this->dataStok($filter);

        return view('inventory.print.stock', array_merge($data, [
            'filter' => $filter,
            'penandatangan' => $this->penandatangan(),
        ]));
    }

    public function stockExport(Request $request): StreamedResponse
    {
        $filter = $this->filterStok($request);
        $items = $this->layanan->laporanStok($filter['kategori'] ?: null, $filter['rendah']);
        $namaFile = 'laporan-stok-kantor-'.now()->format('Ymd-His').'.csv';

        ActivityLogger::catat('ekspor_laporan_inventaris', 'Mengekspor laporan stok barang kantor ('.$items->count().' barang)', null, null, 'inventaris');

        return response()->streamDownload(function () use ($items) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Kode', 'Nama Barang', 'Kategori', 'Satuan', 'Stok', 'Stok Minimum', 'Status Stok', 'Lokasi', 'Keterangan']);
            foreach ($items as $item) {
                fputcsv($out, [
                    $item->kode,
                    $item->nama,
                    $item->kategoriLabel(),
                    $item->satuan,
                    $this->angkaCsv($item->stok),
                    $this->angkaCsv($item->stok_minimum),
                    $item->stokRendah() ? 'Di Bawah Minimum' : 'Aman',
                    $item->lokasi ?? '-',
                    $item->keterangan ?? '-',
                ]);
            }
            fclose($out);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function mutation(Request $request): View
    {
        $filter = $this->filterMutasi($request);

        return view('inventory.reports.mutation', array_merge($this->dataMutasi($filter), ['filter' => $filter]));
    }

    public function mutationPrint(Request $request): View
    {
        $filter = $this->filterMutasi($request);
        $data = $this->dataMutasi($filter);

        return view('inventory.print.mutation', array_merge($data, [
            'filter' => $filter,
            'penandatangan' => $this->penandatangan(),
        ]));
    }

    public function mutationExport(Request $request): StreamedResponse
    {
        $filter = $this->filterMutasi($request);
        $data = $this->layanan->laporanMutasi($filter['dari'], $filter['sampai'], $filter['item_id'] ?: null, $filter['kategori'] ?: null);
        $namaFile = 'laporan-mutasi-barang-'.$filter['dari'].'-sampai-'.$filter['sampai'].'.csv';

        ActivityLogger::catat('ekspor_laporan_inventaris', 'Mengekspor laporan mutasi barang periode '.$filter['dari'].' s.d. '.$filter['sampai'].' ('.$data['mutasi']->count().' baris)', null, null, 'inventaris');

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Tanggal', 'Kode Barang', 'Nama Barang', 'Kategori', 'Satuan', 'Jenis Mutasi', 'Nomor Referensi', 'Masuk', 'Keluar', 'Stok Sebelum', 'Stok Sesudah', 'Keterangan']);
            foreach ($data['mutasi'] as $m) {
                fputcsv($out, [
                    $m->tanggal?->format('Y-m-d'),
                    $m->item?->kode ?? '-',
                    $m->item?->nama ?? '-',
                    $m->item?->kategoriLabel() ?? '-',
                    $m->item?->satuan ?? '-',
                    $m->jenisLabel(),
                    $m->nomor ?? '-',
                    $this->angkaCsv($m->jumlah_masuk),
                    $this->angkaCsv($m->jumlah_keluar),
                    $this->angkaCsv($m->stok_sebelum),
                    $this->angkaCsv($m->stok_sesudah),
                    $m->keterangan ?? '-',
                ]);
            }
            fclose($out);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function dataStok(array $filter): array
    {
        $items = $this->layanan->laporanStok($filter['kategori'] ?: null, $filter['rendah']);

        return [
            'items' => $items,
            'kategoriList' => OfficeItem::daftarKategori(),
            'ringkasan' => [
                'jumlah_barang' => $items->count(),
                'total_stok' => round((float) $items->sum(fn ($i) => (float) $i->stok), 2),
                'jumlah_rendah' => $items->filter(fn (OfficeItem $i) => $i->stokRendah())->count(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function dataMutasi(array $filter): array
    {
        $data = $this->layanan->laporanMutasi($filter['dari'], $filter['sampai'], $filter['item_id'] ?: null, $filter['kategori'] ?: null);

        return array_merge($data, [
            'items' => OfficeItem::query()
                ->when($filter['kategori'] !== '', fn ($q) => $q->where('kategori', $filter['kategori']))
                ->orderBy('nama')
                ->get(),
            'kategoriList' => OfficeItem::daftarKategori(),
        ]);
    }

    /**
     * @return array{kategori: string, rendah: bool}
     */
    protected function filterStok(Request $request): array
    {
        $kategori = (string) $request->query('kategori', '');
        if (! array_key_exists($kategori, OfficeItem::daftarKategori())) {
            $kategori = '';
        }

        return [
            'kategori' => $kategori,
            'rendah' => $request->query('rendah') === '1',
        ];
    }

    /**
     * @return array{kategori: string, item_id: int, dari: string, sampai: string}
     */
    protected function filterMutasi(Request $request): array
    {
        $kategori = (string) $request->query('kategori', '');
        if (! array_key_exists($kategori, OfficeItem::daftarKategori())) {
            $kategori = '';
        }
        $itemId = (int) $request->query('item_id', 0);
        if ($itemId > 0 && ! OfficeItem::query()->whereKey($itemId)->exists()) {
            $itemId = 0;
        }
        $dari = $this->tanggalValid($request->query('dari')) ?: now()->startOfMonth()->toDateString();
        $sampai = $this->tanggalValid($request->query('sampai')) ?: now()->toDateString();
        if ($dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return [
            'kategori' => $kategori,
            'item_id' => $itemId,
            'dari' => $dari,
            'sampai' => $sampai,
        ];
    }

    /**
     * @return array{bendahara: string, ketua: string, tempat: string}
     */
    protected function penandatangan(): array
    {
        $koperasi = Pengaturan::semua();
        $tempat = ! empty($koperasi['nama_desa']) ? 'Desa '.$koperasi['nama_desa'] : (string) ($koperasi['nama_koperasi'] ?? '');

        return [
            'bendahara' => trim((string) (Pengaturan::get('inventaris_bendahara_nama') ?: ($koperasi['bendahara_nama'] ?? 'Bendahara Koperasi'))),
            'ketua' => trim((string) (Pengaturan::get('inventaris_ketua_nama') ?: ($koperasi['ketua_nama'] ?? 'Ketua Koperasi'))),
            'tempat' => $tempat,
        ];
    }

    protected function angkaCsv(mixed $nilai): string
    {
        $angka = (float) $nilai;

        return fmod($angka, 1.0) == 0.0 ? number_format($angka, 0, ',', '') : number_format($angka, 2, ',', '.');
    }

    protected function tanggalValid(mixed $nilai): ?string
    {
        if (! $nilai) {
            return null;
        }
        try {
            return Carbon::parse((string) $nilai)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
