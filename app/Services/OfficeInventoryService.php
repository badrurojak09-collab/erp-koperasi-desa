<?php

namespace App\Services;

use App\Models\OfficeIssue;
use App\Models\OfficeItem;
use App\Models\OfficeReceipt;
use App\Models\OfficeRequest;
use App\Models\OfficeStockAdjustment;
use App\Models\OfficeStockMovement;
use App\Models\User;
use App\Support\Pengaturan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OfficeInventoryService
{
    /**
     * @return array<string, mixed>
     */
    public function prefixDefaults(): array
    {
        return [
            'inventaris_prefix_barang' => 'BRG-',
            'inventaris_prefix_permintaan' => 'PRM-',
            'inventaris_prefix_penerimaan' => 'TRM-',
            'inventaris_prefix_pengeluaran' => 'KLR-',
            'inventaris_prefix_koreksi' => 'ADJ-',
        ];
    }

    protected function prefix(string $key, string $default, string $tanggal = '', bool $denganBulan = false): string
    {
        $nilai = trim((string) Pengaturan::get($key, $default));
        if ($nilai === '') {
            $nilai = $default;
        }

        $waktu = $tanggal !== '' ? Carbon::parse($tanggal) : now();
        $nilai = str_replace(
            ['{tahun}', '{bulan}', '{tanggal}'],
            [$waktu->format('Y'), $waktu->format('m'), $waktu->format('d')],
            $nilai,
        );
        $dasar = rtrim($nilai, '-').'-';
        if ($denganBulan) {
            $dasar .= $waktu->format('Ym').'-';
        }

        return $dasar;
    }

    public function prefixBarang(string $tanggal = ''): string
    {
        return $this->prefix('inventaris_prefix_barang', 'BRG-', $tanggal);
    }

    public function prefixPermintaan(string $tanggal = ''): string
    {
        return $this->prefix('inventaris_prefix_permintaan', 'PRM-', $tanggal, true);
    }

    public function prefixPenerimaan(string $tanggal = ''): string
    {
        return $this->prefix('inventaris_prefix_penerimaan', 'TRM-', $tanggal, true);
    }

    public function prefixPengeluaran(string $tanggal = ''): string
    {
        return $this->prefix('inventaris_prefix_pengeluaran', 'KLR-', $tanggal, true);
    }

    public function prefixKoreksi(string $tanggal = ''): string
    {
        return $this->prefix('inventaris_prefix_koreksi', 'ADJ-', $tanggal, true);
    }

    protected function nomorBerikut(string $tabel, string $kolom, string $awalan): string
    {
        $max = 0;
        foreach (DB::table($tabel)->where($kolom, 'like', $awalan.'%')->pluck($kolom) as $nomor) {
            $sisa = substr((string) $nomor, strlen($awalan));
            if (ctype_digit($sisa)) {
                $max = max($max, (int) $sisa);
            }
        }

        $next = $max + 1;
        do {
            $nomor = $awalan.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $ada = DB::table($tabel)->where($kolom, $nomor)->exists();
            $next++;
        } while ($ada);

        return $nomor;
    }

    public function kodeBarangBaru(string $tanggal = ''): string
    {
        return $this->nomorBerikut('office_items', 'kode', $this->prefixBarang($tanggal));
    }

    public function nomorPenerimaan(string $tanggal): string
    {
        return $this->nomorBerikut('office_receipts', 'nomor', $this->prefixPenerimaan($tanggal));
    }

    public function nomorPermintaan(string $tanggal): string
    {
        return $this->nomorBerikut('office_requests', 'nomor', $this->prefixPermintaan($tanggal));
    }

    public function nomorPengeluaran(string $tanggal): string
    {
        return $this->nomorBerikut('office_issues', 'nomor', $this->prefixPengeluaran($tanggal));
    }

    public function nomorKoreksi(string $tanggal): string
    {
        return $this->nomorBerikut('office_stock_adjustments', 'nomor', $this->prefixKoreksi($tanggal));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function buatBarang(array $data): OfficeItem
    {
        $kode = trim((string) ($data['kode'] ?? ''));
        if ($kode === '') {
            $kode = $this->kodeBarangBaru($data['tanggal'] ?? '');
        }
        if (OfficeItem::query()->where('kode', $kode)->exists()) {
            throw ValidationException::withMessages(['kode' => 'Kode barang sudah digunakan.']);
        }

        $stokAwal = round((float) ($data['stok'] ?? 0), 2);
        $item = OfficeItem::create([
            'kode' => $kode,
            'nama' => trim((string) $data['nama']),
            'kategori' => array_key_exists((string) ($data['kategori'] ?? ''), OfficeItem::daftarKategori()) ? $data['kategori'] : 'atk',
            'satuan' => trim((string) ($data['satuan'] ?? '')) ?: 'buah',
            'stok_minimum' => round((float) ($data['stok_minimum'] ?? 0), 2),
            'stok' => $stokAwal,
            'lokasi' => filled($data['lokasi'] ?? null) ? trim((string) $data['lokasi']) : null,
            'keterangan' => blank($data['keterangan'] ?? null) ? null : trim((string) $data['keterangan']),
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
        ]);

        if ($stokAwal > 0) {
            $tanggal = ! empty($data['tanggal']) ? Carbon::parse($data['tanggal'])->toDateString() : now()->toDateString();
            $this->catatMutasi($item, $tanggal, 'masuk', 'SALDO-AWAL', $item, $stokAwal, 0, 0, $stokAwal, 'Stok awal barang', auth()->id());
        }

        return $item;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function perbaruiBarang(OfficeItem $item, array $data): OfficeItem
    {
        $kode = array_key_exists('kode', $data) && trim((string) $data['kode']) !== ''
            ? trim((string) $data['kode'])
            : $item->kode;
        if (OfficeItem::query()->where('kode', $kode)->whereKeyNot($item->id)->exists()) {
            throw ValidationException::withMessages(['kode' => 'Kode barang sudah digunakan.']);
        }

        $item->update([
            'kode' => $kode,
            'nama' => trim((string) $data['nama']),
            'kategori' => array_key_exists((string) ($data['kategori'] ?? ''), OfficeItem::daftarKategori()) ? $data['kategori'] : $item->kategori,
            'satuan' => trim((string) ($data['satuan'] ?? '')) ?: $item->satuan,
            'stok_minimum' => round((float) ($data['stok_minimum'] ?? $item->stok_minimum), 2),
            'lokasi' => filled($data['lokasi'] ?? null) ? trim((string) $data['lokasi']) : null,
            'keterangan' => blank($data['keterangan'] ?? null) ? null : trim((string) $data['keterangan']),
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $item->is_active,
        ]);

        return $item->fresh();
    }

    public function hapusBarang(OfficeItem $item): void
    {
        $punyaRiwayat = $item->receipts()->exists()
            || $item->requests()->exists()
            || $item->issues()->exists()
            || $item->adjustments()->exists()
            || $item->movements()->exists();
        if ($punyaRiwayat) {
            throw ValidationException::withMessages(['barang' => 'Barang tidak dapat dihapus karena sudah memiliki riwayat stok. Nonaktifkan barang bila tidak dipakai lagi.']);
        }

        $item->delete();
    }

    /**
     * Terima barang: tambah stok dan catat mutasi masuk.
     *
     * @param  array<string, mixed>  $data
     */
    public function terimaBarang(array $data, int $userId): OfficeReceipt
    {
        $item = $this->itemUntukTransaksi($data['item_id'] ?? null);
        $jumlah = round((float) ($data['jumlah'] ?? 0), 2);
        if ($jumlah <= 0) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah penerimaan harus lebih dari 0.']);
        }
        $tanggal = Carbon::parse($data['tanggal'])->toDateString();
        $harga = array_key_exists('harga_satuan', $data) && $data['harga_satuan'] !== null && $data['harga_satuan'] !== ''
            ? round((float) $data['harga_satuan'], 2)
            : null;
        if ($harga !== null && $harga < 0) {
            throw ValidationException::withMessages(['harga_satuan' => 'Harga satuan tidak boleh negatif.']);
        }
        $pemasok = filled($data['pemasok'] ?? null) ? trim((string) $data['pemasok']) : null;
        $dokumen = filled($data['nomor_dokumen'] ?? null) ? trim((string) $data['nomor_dokumen']) : null;
        $keterangan = blank($data['keterangan'] ?? null) ? null : trim((string) $data['keterangan']);

        return DB::transaction(function () use ($item, $jumlah, $tanggal, $harga, $pemasok, $dokumen, $keterangan, $userId) {
            $terkunci = OfficeItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            $sebelum = round((float) $terkunci->stok, 2);
            $sesudah = round($sebelum + $jumlah, 2);
            $terkunci->update(['stok' => $sesudah]);

            $receipt = OfficeReceipt::create([
                'nomor' => $this->nomorPenerimaan($tanggal),
                'tanggal' => $tanggal,
                'item_id' => $terkunci->id,
                'jumlah' => $jumlah,
                'harga_satuan' => $harga,
                'pemasok' => $pemasok,
                'nomor_dokumen' => $dokumen,
                'keterangan' => $keterangan,
                'created_by' => $userId,
            ]);

            $this->catatMutasi($terkunci, $tanggal, 'masuk', $receipt->nomor, $receipt, $jumlah, 0, $sebelum, $sesudah, 'Penerimaan barang'.($pemasok ? ' dari '.$pemasok : ''), $userId);

            return $receipt->fresh(['item', 'creator']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function ajukanPermintaan(array $data, int $userId): OfficeRequest
    {
        $item = $this->itemUntukTransaksi($data['item_id'] ?? null);
        $jumlah = round((float) ($data['jumlah'] ?? 0), 2);
        if ($jumlah <= 0) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah permintaan harus lebih dari 0.']);
        }
        $tanggal = Carbon::parse($data['tanggal'])->toDateString();
        $unit = trim((string) ($data['unit'] ?? ''));
        if ($unit === '') {
            throw ValidationException::withMessages(['unit' => 'Unit atau bagian wajib diisi.']);
        }
        $keperluan = trim((string) ($data['keperluan'] ?? ''));
        if ($keperluan === '') {
            throw ValidationException::withMessages(['keperluan' => 'Keperluan wajib diisi.']);
        }

        $request = OfficeRequest::create([
            'nomor' => $this->nomorPermintaan($tanggal),
            'tanggal' => $tanggal,
            'unit' => $unit,
            'item_id' => $item->id,
            'jumlah' => $jumlah,
            'keperluan' => $keperluan,
            'status' => 'diajukan',
            'created_by' => $userId,
        ]);

        return $request->fresh(['item', 'creator']);
    }

    public function setujuiPermintaan(OfficeRequest $request, int $userId): OfficeRequest
    {
        if (! $request->bolehDisetujui()) {
            throw ValidationException::withMessages(['status' => 'Permintaan dengan status '.$request->statusLabel().' tidak dapat disetujui.']);
        }
        $request->update([
            'status' => 'disetujui',
            'disetujui_oleh' => $userId,
            'disetujui_at' => now(),
            'alasan_penolakan' => null,
        ]);

        return $request->fresh(['item', 'creator', 'penyetuju', 'penyerah']);
    }

    public function tolakPermintaan(OfficeRequest $request, string $alasan, int $userId): OfficeRequest
    {
        if (! $request->bolehDisetujui()) {
            throw ValidationException::withMessages(['status' => 'Permintaan dengan status '.$request->statusLabel().' tidak dapat ditolak.']);
        }
        $alasan = trim($alasan);
        if ($alasan === '') {
            throw ValidationException::withMessages(['alasan' => 'Alasan penolakan wajib diisi.']);
        }
        $request->update([
            'status' => 'ditolak',
            'alasan_penolakan' => $alasan,
            'disetujui_oleh' => $userId,
            'disetujui_at' => now(),
        ]);

        return $request->fresh(['item', 'creator', 'penyetuju', 'penyerah']);
    }

    /**
     * Serahkan barang: kurangi stok dan catat penerima.
     */
    public function serahkanPermintaan(OfficeRequest $request, string $penerima, int $userId): OfficeRequest
    {
        if (! $request->bolehDiserahkan()) {
            throw ValidationException::withMessages(['status' => 'Hanya permintaan berstatus disetujui yang dapat diserahkan.']);
        }
        $penerima = trim($penerima);
        if ($penerima === '') {
            throw ValidationException::withMessages(['penerima' => 'Nama penerima wajib diisi.']);
        }
        $tanggal = now()->toDateString();

        return DB::transaction(function () use ($request, $penerima, $userId, $tanggal) {
            $item = OfficeItem::query()->whereKey($request->item_id)->lockForUpdate()->first();
            if (! $item) {
                throw ValidationException::withMessages(['item_id' => 'Barang permintaan tidak ditemukan.']);
            }
            $sebelum = round((float) $item->stok, 2);
            $jumlah = round((float) $request->jumlah, 2);
            if ($sebelum + 0.0001 < $jumlah) {
                throw ValidationException::withMessages(['jumlah' => 'Stok barang tidak mencukupi. Stok tersedia '.$this->formatJumlah($sebelum).' '.$item->satuan.'.']);
            }
            $sesudah = round($sebelum - $jumlah, 2);
            $item->update(['stok' => $sesudah]);

            $request->update([
                'status' => 'diserahkan',
                'diserahkan_oleh' => $userId,
                'diserahkan_at' => now(),
                'nama_penerima' => $penerima,
            ]);

            $this->catatMutasi($item, $tanggal, 'keluar', $request->nomor, $request, 0, $jumlah, $sebelum, $sesudah, 'Penyerahan permintaan '.$request->nomor.' kepada '.$penerima.' ('.$request->unit.')', $userId);

            return $request->fresh(['item', 'creator', 'penyetuju', 'penyerah']);
        });
    }

    /**
     * Pengeluaran barang langsung oleh bendahara untuk keperluan mendesak.
     *
     * @param  array<string, mixed>  $data
     */
    public function keluarkanBarangLangsung(array $data, int $userId): OfficeIssue
    {
        $item = $this->itemUntukTransaksi($data['item_id'] ?? null);
        $jumlah = round((float) ($data['jumlah'] ?? 0), 2);
        if ($jumlah <= 0) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah pengeluaran harus lebih dari 0.']);
        }
        $tanggal = Carbon::parse($data['tanggal'])->toDateString();
        $penerima = trim((string) ($data['penerima'] ?? ''));
        if ($penerima === '') {
            throw ValidationException::withMessages(['penerima' => 'Nama penerima wajib diisi.']);
        }
        $keperluan = trim((string) ($data['keperluan'] ?? ''));
        if ($keperluan === '') {
            throw ValidationException::withMessages(['keperluan' => 'Keperluan wajib diisi.']);
        }
        $keterangan = blank($data['keterangan'] ?? null) ? null : trim((string) $data['keterangan']);

        return DB::transaction(function () use ($item, $jumlah, $tanggal, $penerima, $keperluan, $keterangan, $userId) {
            $terkunci = OfficeItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            $sebelum = round((float) $terkunci->stok, 2);
            if ($sebelum + 0.0001 < $jumlah) {
                throw ValidationException::withMessages(['jumlah' => 'Stok barang tidak mencukupi. Stok tersedia '.$this->formatJumlah($sebelum).' '.$terkunci->satuan.'.']);
            }
            $sesudah = round($sebelum - $jumlah, 2);
            $terkunci->update(['stok' => $sesudah]);

            $issue = OfficeIssue::create([
                'nomor' => $this->nomorPengeluaran($tanggal),
                'tanggal' => $tanggal,
                'item_id' => $terkunci->id,
                'jumlah' => $jumlah,
                'penerima' => $penerima,
                'keperluan' => $keperluan,
                'keterangan' => $keterangan,
                'created_by' => $userId,
            ]);

            $this->catatMutasi($terkunci, $tanggal, 'keluar', $issue->nomor, $issue, 0, $jumlah, $sebelum, $sesudah, 'Pengeluaran langsung untuk '.$penerima.': '.$keperluan, $userId);

            return $issue->fresh(['item', 'creator']);
        });
    }

    /**
     * Koreksi stok (stock opname): stok fisik menggantikan stok sistem.
     *
     * @param  array<string, mixed>  $data
     */
    public function koreksiStok(array $data, int $userId): OfficeStockAdjustment
    {
        $item = $this->itemUntukTransaksi($data['item_id'] ?? null);
        $tanggal = Carbon::parse($data['tanggal'])->toDateString();
        $fisik = round((float) ($data['stok_fisik'] ?? 0), 2);
        if ($fisik < 0) {
            throw ValidationException::withMessages(['stok_fisik' => 'Stok hasil hitung fisik tidak boleh negatif.']);
        }
        $alasan = trim((string) ($data['alasan'] ?? ''));
        if ($alasan === '') {
            throw ValidationException::withMessages(['alasan' => 'Alasan koreksi stok wajib diisi.']);
        }

        return DB::transaction(function () use ($item, $tanggal, $fisik, $alasan, $userId) {
            $terkunci = OfficeItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            $sistem = round((float) $terkunci->stok, 2);
            $selisih = round($fisik - $sistem, 2);
            $terkunci->update(['stok' => $fisik]);

            $adjustment = OfficeStockAdjustment::create([
                'nomor' => $this->nomorKoreksi($tanggal),
                'tanggal' => $tanggal,
                'item_id' => $terkunci->id,
                'stok_sistem' => $sistem,
                'stok_fisik' => $fisik,
                'selisih' => $selisih,
                'alasan' => $alasan,
                'created_by' => $userId,
            ]);

            $masuk = $selisih > 0 ? $selisih : 0;
            $keluar = $selisih < 0 ? abs($selisih) : 0;
            $this->catatMutasi($terkunci, $tanggal, 'penyesuaian', $adjustment->nomor, $adjustment, $masuk, $keluar, $sistem, $fisik, 'Koreksi stok: '.$alasan, $userId);

            return $adjustment->fresh(['item', 'creator']);
        });
    }

    /**
     * Aturan siapa saja yang boleh menyetujui permintaan.
     *
     * @return array<int, string>
     */
    public function peranPenyetuju(): array
    {
        $mentah = Pengaturan::get('inventaris_penyetuju', 'bendahara,ketua');
        $daftar = is_array($mentah) ? $mentah : explode(',', (string) $mentah);
        $valid = array_keys(config('akses.roles', []));

        $hasil = [];
        foreach ($daftar as $peran) {
            $peran = trim((string) $peran);
            if ($peran !== '' && in_array($peran, $valid, true) && ! in_array($peran, $hasil, true)) {
                $hasil[] = $peran;
            }
        }

        return $hasil;
    }

    public function bolehMenyetujui(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->isSuperAdmin()) {
            return true;
        }
        if (! $user->hasPermission('inventory.approve')) {
            return false;
        }
        foreach ($this->peranPenyetuju() as $peran) {
            if ($user->hasPeran($peran)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ringkasan untuk halaman utama inventaris.
     *
     * @return array<string, mixed>
     */
    public function ringkasan(): array
    {
        $items = OfficeItem::query()->orderBy('nama')->get();
        $stokRendah = $items->filter(fn (OfficeItem $item) => $item->is_active && $item->stokRendah())->values();

        return [
            'jumlah_barang' => $items->count(),
            'jumlah_barang_aktif' => $items->where('is_active', true)->count(),
            'total_stok' => round((float) $items->sum(fn (OfficeItem $i) => (float) $i->stok), 2),
            'jumlah_stok_rendah' => $stokRendah->count(),
            'stok_rendah' => $stokRendah,
            'jumlah_permintaan_diajukan' => OfficeRequest::query()->where('status', 'diajukan')->count(),
            'permintaan_menunggu' => OfficeRequest::query()->with(['item', 'creator'])->where('status', 'diajukan')->orderByDesc('tanggal')->orderByDesc('id')->limit(5)->get(),
            'mutasi_terbaru' => OfficeStockMovement::query()->with('item')->orderByDesc('tanggal')->orderByDesc('id')->limit(8)->get(),
            'stok_per_kategori' => collect(OfficeItem::daftarKategori())->map(function ($label, $kode) use ($items) {
                $rows = $items->where('kategori', $kode);

                return [
                    'kode' => $kode,
                    'label' => $label,
                    'jumlah_barang' => $rows->count(),
                    'total_stok' => round((float) $rows->sum(fn (OfficeItem $i) => (float) $i->stok), 2),
                ];
            })->values()->all(),
        ];
    }

    /**
     * @return Collection<int, OfficeItem>
     */
    public function laporanStok(?string $kategori = null, bool $hanyaRendah = false): Collection
    {
        return OfficeItem::query()
            ->when($kategori && array_key_exists($kategori, OfficeItem::daftarKategori()), fn ($q) => $q->where('kategori', $kategori))
            ->orderBy('kategori')
            ->orderBy('nama')
            ->get()
            ->when($hanyaRendah, fn (Collection $rows) => $rows->filter(fn (OfficeItem $item) => $item->stokRendah())->values())
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    public function laporanMutasi(string $dari, string $sampai, ?int $itemId = null, ?string $kategori = null): array
    {
        $items = OfficeItem::query()
            ->when($itemId, fn ($q) => $q->whereKey($itemId))
            ->when($kategori && array_key_exists($kategori, OfficeItem::daftarKategori()), fn ($q) => $q->where('kategori', $kategori))
            ->orderBy('kategori')
            ->orderBy('nama')
            ->get();

        $itemIds = $items->pluck('id')->all();

        $mutasi = OfficeStockMovement::query()
            ->with(['item', 'creator'])
            ->whereIn('item_id', $itemIds)
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $awalSebelum = OfficeStockMovement::query()
            ->whereIn('item_id', $itemIds)
            ->whereDate('tanggal', '<', $dari)
            ->selectRaw('item_id, COALESCE(SUM(jumlah_masuk), 0) - COALESCE(SUM(jumlah_keluar), 0) AS saldo')
            ->groupBy('item_id')
            ->pluck('saldo', 'item_id');

        $rekap = $items->map(function (OfficeItem $item) use ($mutasi, $awalSebelum) {
            $rows = $mutasi->where('item_id', $item->id);
            $masuk = round((float) $rows->sum('jumlah_masuk'), 2);
            $keluar = round((float) $rows->sum('jumlah_keluar'), 2);
            $awal = round((float) ($awalSebelum[$item->id] ?? 0), 2);

            return [
                'item' => $item,
                'saldo_awal' => $awal,
                'masuk' => $masuk,
                'keluar' => $keluar,
                'saldo_akhir' => round($awal + $masuk - $keluar, 2),
                'jumlah_mutasi' => $rows->count(),
            ];
        })->values();

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'item_id' => $itemId,
            'kategori' => $kategori,
            'items' => $items,
            'mutasi' => $mutasi,
            'rekap' => $rekap,
            'total_masuk' => round((float) $mutasi->sum('jumlah_masuk'), 2),
            'total_keluar' => round((float) $mutasi->sum('jumlah_keluar'), 2),
        ];
    }

    protected function itemUntukTransaksi(mixed $itemId): OfficeItem
    {
        $item = OfficeItem::query()->find($itemId);
        if (! $item) {
            throw ValidationException::withMessages(['item_id' => 'Barang tidak ditemukan.']);
        }
        if (! $item->is_active) {
            throw ValidationException::withMessages(['item_id' => 'Barang tidak aktif dan tidak dapat dipakai transaksi.']);
        }

        return $item;
    }

    protected function catatMutasi(
        OfficeItem $item,
        string $tanggal,
        string $jenis,
        string $nomor,
        object $referensi,
        float $masuk,
        float $keluar,
        float $sebelum,
        float $sesudah,
        string $keterangan,
        ?int $userId,
    ): OfficeStockMovement {
        return OfficeStockMovement::create([
            'tanggal' => $tanggal,
            'item_id' => $item->id,
            'jenis' => $jenis,
            'nomor' => $nomor,
            'referensi_type' => $referensi->getMorphClass(),
            'referensi_id' => $referensi->getKey(),
            'jumlah_masuk' => round($masuk, 2),
            'jumlah_keluar' => round($keluar, 2),
            'stok_sebelum' => round($sebelum, 2),
            'stok_sesudah' => round($sesudah, 2),
            'keterangan' => mb_substr($keterangan, 0, 500),
            'created_by' => $userId,
        ]);
    }

    protected function formatJumlah(float $angka): string
    {
        return rtrim(rtrim(number_format($angka, 2, ',', '.'), '0'), ',');
    }
}
