<?php

namespace App\Services;

use App\Models\Product;
use App\Models\UmkmGoodsReceipt;
use App\Models\UmkmPartner;
use App\Models\UmkmPayment;
use App\Models\UmkmProduct;
use App\Models\UmkmStockOpname;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Logika modul UMKM: barang masuk dari pemasok UMKM (menambah stok dan harga modal),
 * pembayaran utang (sebagian/penuh), stok opname, dan jurnal otomatis.
 */
class UmkmService
{
    public function __construct(
        protected UmkmNumberGenerator $nomor,
        protected AccountingService $akuntansi,
    ) {}

    /**
     * @param  array{umkm_id: int|string, tanggal: string, bayar_langsung?: mixed, metode_bayar?: string|null, catatan?: string|null, items: array<int, array{nama_barang?: string|null, kategori?: string|null, satuan?: string|null, qty?: mixed, harga_modal?: mixed, harga_jual?: mixed}>}  $data
     */
    public function buatBarangMasuk(array $data, int $userId): UmkmGoodsReceipt
    {
        return DB::transaction(function () use ($data, $userId) {
            $umkm = UmkmPartner::query()->find($data['umkm_id'] ?? null);
            if (! $umkm || ! $umkm->aktif) {
                throw ValidationException::withMessages(['umkm_id' => 'Pilih UMKM pemasok yang aktif.']);
            }

            $tanggal = (string) ($data['tanggal'] ?? '');
            if ($tanggal === '') {
                throw ValidationException::withMessages(['tanggal' => 'Tanggal barang masuk wajib diisi.']);
            }
            $this->akuntansi->pastikanPeriodeTerbuka($tanggal, 'Barang masuk UMKM');

            $items = [];
            $total = 0.0;

            foreach (array_values((array) ($data['items'] ?? [])) as $i => $row) {
                $nama = trim((string) ($row['nama_barang'] ?? ''));
                $qty = round((float) ($row['qty'] ?? 0), 2);
                $hargaModal = round((float) ($row['harga_modal'] ?? 0), 2);
                $hargaJual = round((float) ($row['harga_jual'] ?? 0), 2);

                if ($nama === '' && $qty <= 0 && $hargaModal <= 0 && $hargaJual <= 0) {
                    continue; // baris kosong diabaikan
                }
                if ($nama === '') {
                    throw ValidationException::withMessages(['items.'.$i.'.nama_barang' => 'Baris '.($i + 1).': nama barang wajib diisi.']);
                }
                if ($qty <= 0) {
                    throw ValidationException::withMessages(['items.'.$i.'.qty' => 'Baris '.($i + 1).': jumlah barang harus lebih dari 0.']);
                }
                if ($hargaModal <= 0) {
                    throw ValidationException::withMessages(['items.'.$i.'.harga_modal' => 'Baris '.($i + 1).': harga modal harus lebih dari Rp 0.']);
                }
                if ($hargaJual <= 0) {
                    throw ValidationException::withMessages(['items.'.$i.'.harga_jual' => 'Baris '.($i + 1).': harga jual harus lebih dari Rp 0.']);
                }

                $kategori = trim((string) ($row['kategori'] ?? ''));
                $satuan = trim((string) ($row['satuan'] ?? ''));
                $subtotal = round($qty * $hargaModal, 2);
                $total += $subtotal;

                $items[] = [
                    'nama_barang' => $nama,
                    'kategori' => $kategori !== '' ? $kategori : null,
                    'satuan' => $satuan !== '' ? $satuan : 'pcs',
                    'qty' => $qty,
                    'harga_modal' => $hargaModal,
                    'harga_jual' => $hargaJual,
                    'subtotal' => $subtotal,
                ];
            }

            if ($items === []) {
                throw ValidationException::withMessages(['items' => 'Tambahkan minimal satu barang dengan jumlah dan harga yang benar.']);
            }

            $total = round($total, 2);
            $bayar = round((float) ($data['bayar_langsung'] ?? 0), 2);
            if ($bayar < 0) {
                throw ValidationException::withMessages(['bayar_langsung' => 'Bayar langsung tidak boleh negatif.']);
            }
            if ($bayar > $total + 0.005) {
                throw ValidationException::withMessages(['bayar_langsung' => 'Bayar langsung '.rupiah($bayar).' tidak boleh melebihi total barang masuk '.rupiah($total).'.']);
            }
            $metode = (string) ($data['metode_bayar'] ?? '');
            if ($bayar > 0 && ! in_array($metode, ['tunai', 'transfer'], true)) {
                throw ValidationException::withMessages(['metode_bayar' => 'Pilih metode pembayaran Tunai atau Transfer untuk bayar langsung.']);
            }

            $receipt = UmkmGoodsReceipt::create([
                'nomor' => $this->nomor->barangMasuk((int) substr($tanggal, 0, 4)),
                'tanggal' => $tanggal,
                'umkm_id' => $umkm->id,
                'total' => $total,
                'bayar_langsung' => $bayar,
                'metode_bayar' => $bayar > 0 ? $metode : null,
                'catatan' => blank($data['catatan'] ?? null) ? null : trim((string) $data['catatan']),
                'created_by' => $userId,
            ]);

            foreach ($items as $item) {
                $product = UmkmProduct::query()
                    ->whereRaw('LOWER(nama) = ?', [mb_strtolower($item['nama_barang'])])
                    ->lockForUpdate()
                    ->first();

                if (! $product) {
                    $product = UmkmProduct::create([
                        'umkm_id' => $umkm->id,
                        'nama' => $item['nama_barang'],
                        'kategori' => $item['kategori'],
                        'satuan' => $item['satuan'],
                        'stok' => $item['qty'],
                        'harga_modal_terakhir' => $item['harga_modal'],
                        'harga_modal_rata' => $item['harga_modal'],
                        'harga_jual' => $item['harga_jual'],
                    ]);
                } else {
                    $stokLama = (float) $product->stok;
                    $stokBaru = round($stokLama + $item['qty'], 2);
                    $rataLama = (float) $product->harga_modal_rata;
                    $rataBaru = $stokBaru > 0
                        ? round((($stokLama * $rataLama) + ($item['qty'] * $item['harga_modal'])) / $stokBaru, 2)
                        : $item['harga_modal'];

                    $product->update([
                        'umkm_id' => $umkm->id,
                        'nama' => $product->nama,
                        'kategori' => $item['kategori'] ?? $product->kategori,
                        'satuan' => $item['satuan'] ?: $product->satuan,
                        'stok' => $stokBaru,
                        'harga_modal_terakhir' => $item['harga_modal'],
                        'harga_modal_rata' => $rataBaru,
                        'harga_jual' => $item['harga_jual'],
                    ]);
                }

                $receipt->items()->create(array_merge($item, ['product_id' => $product->id]));
                $this->sinkronKeProdukUnit($product->fresh());
            }

            $receipt = $receipt->fresh(['items', 'umkm']);
            $this->akuntansi->dariBarangMasuk($receipt);

            return $receipt;
        });
    }

    /**
     * @param  array{tanggal: string, jumlah: mixed, metode?: string|null, catatan?: string|null}  $data
     */
    public function catatPembayaran(UmkmGoodsReceipt $receipt, array $data, int $userId): UmkmPayment
    {
        return DB::transaction(function () use ($receipt, $data, $userId) {
            $receipt = UmkmGoodsReceipt::query()->lockForUpdate()->findOrFail($receipt->id);
            $sisa = $receipt->sisa();

            if ($sisa <= 0.005) {
                throw ValidationException::withMessages(['receipt' => 'Barang masuk '.$receipt->nomor.' sudah lunas.']);
            }

            $jumlah = round((float) ($data['jumlah'] ?? 0), 2);
            if ($jumlah <= 0) {
                throw ValidationException::withMessages(['jumlah' => 'Jumlah bayar harus lebih dari Rp 0.']);
            }
            if ($jumlah > $sisa + 0.005) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah bayar '.rupiah($jumlah).' melebihi sisa utang '.rupiah($sisa).'.',
                ]);
            }

            $metode = (string) ($data['metode'] ?? 'tunai');
            if (! in_array($metode, ['tunai', 'transfer'], true)) {
                throw ValidationException::withMessages(['metode' => 'Metode pembayaran harus tunai atau transfer.']);
            }

            $tanggal = (string) ($data['tanggal'] ?? '');
            if ($tanggal === '') {
                throw ValidationException::withMessages(['tanggal' => 'Tanggal pembayaran wajib diisi.']);
            }
            $this->akuntansi->pastikanPeriodeTerbuka($tanggal, 'Pembayaran UMKM');

            $payment = UmkmPayment::create([
                'nomor_kwitansi' => $this->nomor->kwitansi((int) substr($tanggal, 0, 4)),
                'receipt_id' => $receipt->id,
                'umkm_id' => $receipt->umkm_id,
                'tanggal' => $tanggal,
                'jumlah' => $jumlah,
                'metode' => $metode,
                'catatan' => blank($data['catatan'] ?? null) ? null : trim((string) $data['catatan']),
                'created_by' => $userId,
            ]);

            $payment = $payment->fresh(['receipt', 'umkm']);
            $this->akuntansi->dariPembayaranUmkm($payment);

            return $payment;
        });
    }

    /**
     * @param  array{tanggal: string, stok_fisik: mixed, catatan?: string|null}  $data
     */
    public function opname(UmkmProduct $product, array $data, int $userId): UmkmStockOpname
    {
        return DB::transaction(function () use ($product, $data, $userId) {
            $product = UmkmProduct::query()->lockForUpdate()->findOrFail($product->id);
            $sebelum = round((float) $product->stok, 2);
            $fisik = round((float) ($data['stok_fisik'] ?? 0), 2);

            if ($fisik < 0) {
                throw ValidationException::withMessages(['stok_fisik' => 'Stok fisik tidak boleh negatif.']);
            }

            $opname = UmkmStockOpname::create([
                'product_id' => $product->id,
                'tanggal' => $data['tanggal'],
                'stok_sebelum' => $sebelum,
                'stok_fisik' => $fisik,
                'selisih' => round($fisik - $sebelum, 2),
                'catatan' => blank($data['catatan'] ?? null) ? null : trim((string) $data['catatan']),
                'created_by' => $userId,
            ]);

            $product->update(['stok' => $fisik]);
            $this->sinkronKeProdukUnit($product->fresh());

            return $opname->fresh('product');
        });
    }

    /**
     * Sinkronkan stok dan harga barang UMKM ke produk Unit Usaha hasil salinan (satu arah).
     */
    public function sinkronKeProdukUnit(UmkmProduct $product): void
    {
        $modal = (float) $product->harga_modal_rata;
        Product::query()
            ->where('umkm_product_id', $product->id)
            ->update([
                'stok' => $product->stok,
                'harga_beli' => $modal > 0 ? $modal : $product->harga_modal_terakhir,
                'harga_modal' => $modal,
                'harga_jual' => $product->harga_jual,
            ]);
    }
}
