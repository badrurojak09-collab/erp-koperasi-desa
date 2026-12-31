<?php

namespace App\Services;

use App\Models\BusinessUnit;
use App\Models\CashDeposit;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockAdjustment;
use App\Models\UmkmProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Logika unit usaha: penjualan (potong stok, kembalian, jurnal), void penjualan,
 * pembelian (tambah stok, jurnal), penyesuaian stok, dan setoran kas unit usaha.
 */
class BusinessService
{
    public function __construct(
        protected BusinessNumberGenerator $nomor,
        protected AccountingService $akuntansi,
    ) {}

    /**
     * @param  array{business_unit_id: int|string, tanggal: string, nama_pembeli?: string|null, bayar?: mixed, keterangan?: string|null, items: array<int, array{product_id: int|string, qty: mixed, harga?: mixed}>}  $data
     */
    public function buatPenjualan(array $data, int $userId): Sale
    {
        return DB::transaction(function () use ($data, $userId) {
            $unit = BusinessUnit::query()->find($data['business_unit_id'] ?? null);
            if (! $unit || ! $unit->aktif) {
                throw ValidationException::withMessages(['business_unit_id' => 'Unit usaha tidak ditemukan atau tidak aktif.']);
            }

            $items = [];
            $total = 0.0;
            $totalHpp = 0.0;

            foreach ((array) ($data['items'] ?? []) as $i => $row) {
                $qty = round((float) ($row['qty'] ?? 0), 2);
                if ($qty <= 0) {
                    continue;
                }
                $product = Product::query()->lockForUpdate()->find($row['product_id'] ?? null);
                if (! $product || ! $product->aktif || (int) $product->business_unit_id !== (int) $unit->id) {
                    throw ValidationException::withMessages(['items' => 'Baris '.($i + 1).': produk tidak ditemukan atau tidak aktif di unit usaha ini.']);
                }

                // Produk hasil salinan UMKM: stok dan harga modal mengikuti data UMKM.
                $umkm = null;
                if ($product->umkm_product_id) {
                    $umkm = UmkmProduct::query()->lockForUpdate()->find($product->umkm_product_id);
                    if (! $umkm) {
                        throw ValidationException::withMessages(['items' => 'Baris '.($i + 1).': barang UMKM untuk produk '.$product->nama.' tidak ditemukan.']);
                    }
                    $stokTersedia = (float) $umkm->stok;
                    $hargaModal = (float) $umkm->harga_modal_rata > 0 ? (float) $umkm->harga_modal_rata : $product->hargaModalPakai();
                } else {
                    $stokTersedia = (float) $product->stok;
                    $hargaModal = $product->hargaModalPakai();
                }

                if ($stokTersedia < $qty) {
                    throw ValidationException::withMessages([
                        'items' => 'Stok '.$product->nama.' tidak cukup. Sisa stok '.angka($stokTersedia, 2).' '.$product->satuan.', diminta '.angka($qty, 2).' '.$product->satuan.'.',
                    ]);
                }

                $harga = round((float) $product->harga_jual, 2);
                $subtotal = round($qty * $harga, 2);
                $total += $subtotal;
                $hargaModal = round($hargaModal, 2);
                $totalHpp += round($qty * $hargaModal, 2);

                $items[] = [
                    'product_id' => $product->id,
                    'nama_produk' => $product->nama,
                    'satuan' => $product->satuan,
                    'qty' => $qty,
                    'harga' => $harga,
                    'harga_modal' => $hargaModal,
                    'subtotal' => $subtotal,
                    'umkm_product_id' => $umkm?->id,
                ];
            }

            if ($items === []) {
                throw ValidationException::withMessages(['items' => 'Pilih minimal satu produk dengan jumlah lebih dari 0.']);
            }

            $total = round($total, 2);
            $bayar = round((float) ($data['bayar'] ?? 0), 2);
            if ($bayar < $total) {
                throw ValidationException::withMessages(['bayar' => 'Uang bayar '.rupiah($bayar).' kurang dari total belanja '.rupiah($total).'.']);
            }

            $sale = Sale::create([
                'business_unit_id' => $unit->id,
                'nomor' => $this->nomor->penjualan((int) substr((string) $data['tanggal'], 0, 4)),
                'tanggal' => $data['tanggal'],
                'nama_pembeli' => blank($data['nama_pembeli'] ?? null) ? null : trim((string) $data['nama_pembeli']),
                'total' => $total,
                'total_hpp' => round($totalHpp, 2),
                'bayar' => $bayar,
                'kembalian' => round($bayar - $total, 2),
                'status' => 'sah',
                'keterangan' => blank($data['keterangan'] ?? null) ? null : trim((string) $data['keterangan']),
                'created_by' => $userId,
            ]);

            foreach ($items as $item) {
                $sale->items()->create(collect($item)->except('umkm_product_id')->all());
                Product::query()->whereKey($item['product_id'])->decrement('stok', $item['qty']);
                if (! empty($item['umkm_product_id'])) {
                    UmkmProduct::query()->whereKey($item['umkm_product_id'])->decrement('stok', $item['qty']);
                }
            }

            $sale = $sale->fresh(['items', 'unit']);
            $this->akuntansi->dariPenjualan($sale);

            return $sale;
        });
    }

    public function voidPenjualan(Sale $sale, string $alasan, int $userId): Sale
    {
        if ($sale->isVoid()) {
            throw ValidationException::withMessages(['sale' => 'Penjualan '.$sale->nomor.' sudah dibatalkan (void).']);
        }

        return DB::transaction(function () use ($sale, $alasan, $userId) {
            $sale->loadMissing('items');
            foreach ($sale->items as $item) {
                if ($item->product_id) {
                    Product::query()->whereKey($item->product_id)->increment('stok', $item->qty);
                    $produk = Product::query()->find($item->product_id);
                    if ($produk?->umkm_product_id) {
                        UmkmProduct::query()->whereKey($produk->umkm_product_id)->increment('stok', $item->qty);
                    }
                }
            }

            $sale->update([
                'status' => 'void',
                'alasan_void' => trim($alasan),
                'void_by' => $userId,
                'void_at' => now(),
            ]);

            $this->akuntansi->balikPenjualan($sale, trim($alasan), $userId);

            return $sale->fresh(['items', 'unit']);
        });
    }

    /**
     * @param  array{business_unit_id: int|string, tanggal: string, supplier?: string|null, keterangan?: string|null, items: array<int, array{product_id: int|string, qty: mixed, harga: mixed}>}  $data
     */
    public function buatPembelian(array $data, int $userId): Purchase
    {
        return DB::transaction(function () use ($data, $userId) {
            $unit = BusinessUnit::query()->find($data['business_unit_id'] ?? null);
            if (! $unit || ! $unit->aktif) {
                throw ValidationException::withMessages(['business_unit_id' => 'Unit usaha tidak ditemukan atau tidak aktif.']);
            }

            $items = [];
            $total = 0.0;
            foreach ((array) ($data['items'] ?? []) as $i => $row) {
                $qty = round((float) ($row['qty'] ?? 0), 2);
                $harga = round((float) ($row['harga'] ?? 0), 2);
                if ($qty <= 0 && $harga <= 0) {
                    continue;
                }
                if ($qty <= 0 || $harga <= 0) {
                    throw ValidationException::withMessages(['items' => 'Baris '.($i + 1).': jumlah dan harga beli harus lebih dari 0.']);
                }
                $product = Product::query()->lockForUpdate()->find($row['product_id'] ?? null);
                if (! $product || (int) $product->business_unit_id !== (int) $unit->id) {
                    throw ValidationException::withMessages(['items' => 'Baris '.($i + 1).': produk tidak ditemukan di unit usaha ini.']);
                }
                if ($product->umkm_product_id) {
                    throw ValidationException::withMessages(['items' => 'Baris '.($i + 1).': produk '.$product->nama.' adalah salinan barang UMKM. Stok dan harga modalnya mengikuti modul UMKM, tidak dapat dibeli lewat Unit Usaha.']);
                }
                $subtotal = round($qty * $harga, 2);
                $total += $subtotal;
                $items[] = [
                    'product_id' => $product->id,
                    'nama_produk' => $product->nama,
                    'qty' => $qty,
                    'harga' => $harga,
                    'subtotal' => $subtotal,
                ];
            }

            if ($items === []) {
                throw ValidationException::withMessages(['items' => 'Isi minimal satu produk pada pembelian.']);
            }

            $purchase = Purchase::create([
                'business_unit_id' => $unit->id,
                'nomor' => $this->nomor->pembelian((int) substr((string) $data['tanggal'], 0, 4)),
                'tanggal' => $data['tanggal'],
                'supplier' => blank($data['supplier'] ?? null) ? null : trim((string) $data['supplier']),
                'total' => round($total, 2),
                'keterangan' => blank($data['keterangan'] ?? null) ? null : trim((string) $data['keterangan']),
                'status' => 'sah',
                'created_by' => $userId,
            ]);

            foreach ($items as $item) {
                $purchase->items()->create($item);
                $product = Product::query()->lockForUpdate()->find($item['product_id']);
                if ($product) {
                    $stokLama = (float) $product->stok;
                    $modalLama = $product->hargaModalPakai();
                    $stokBaru = round($stokLama + $item['qty'], 2);
                    $modalBaru = $stokBaru > 0
                        ? round((($stokLama * $modalLama) + ($item['qty'] * $item['harga'])) / $stokBaru, 2)
                        : $item['harga'];
                    $product->update([
                        'harga_beli' => $item['harga'],
                        'harga_modal' => $modalBaru,
                        'stok' => $stokBaru,
                    ]);
                }
            }

            $purchase = $purchase->fresh(['items', 'unit']);
            $this->akuntansi->dariPembelian($purchase);

            return $purchase;
        });
    }

    /**
     * Salin satu barang UMKM menjadi produk Unit Usaha (satu arah: UMKM menjadi sumber stok).
     */
    public function jadikanProdukDariUmkm(UmkmProduct $umkmProduct, int $unitId): Product
    {
        return DB::transaction(function () use ($umkmProduct, $unitId) {
            $unit = BusinessUnit::query()->find($unitId);
            if (! $unit || ! $unit->aktif) {
                throw ValidationException::withMessages(['business_unit_id' => 'Pilih unit usaha yang aktif.']);
            }

            $umkmProduct = UmkmProduct::query()->lockForUpdate()->find($umkmProduct->id);
            if (! $umkmProduct) {
                throw ValidationException::withMessages(['product' => 'Barang UMKM tidak ditemukan.']);
            }

            $ada = Product::query()->where('umkm_product_id', $umkmProduct->id)->first();
            if ($ada) {
                throw ValidationException::withMessages(['product' => 'Barang '.$umkmProduct->nama.' sudah menjadi produk Unit Usaha dengan kode '.$ada->kode]);
            }

            $kode = 'UMKM-'.str_pad((string) $umkmProduct->id, 4, '0', STR_PAD_LEFT);
            $dasar = $kode;
            $urutan = 2;
            while (Product::query()->where('kode', $kode)->exists()) {
                $kode = $dasar.'-'.$urutan++;
            }

            $modal = (float) $umkmProduct->harga_modal_rata;
            if ($modal <= 0) {
                $modal = (float) $umkmProduct->harga_modal_terakhir;
            }
            $jual = (float) $umkmProduct->harga_jual;

            return Product::create([
                'business_unit_id' => $unit->id,
                'umkm_product_id' => $umkmProduct->id,
                'kode' => $kode,
                'nama' => $umkmProduct->nama,
                'satuan' => $umkmProduct->satuan ?: 'pcs',
                'harga_beli' => $modal,
                'harga_modal' => $modal,
                'harga_jual' => $jual > 0 ? $jual : $modal,
                'stok' => (float) $umkmProduct->stok,
                'stok_minimum' => 0,
                'aktif' => true,
            ]);
        });
    }

    /**
     * @param  array{business_unit_id: int|string, tanggal: string, jumlah: mixed, keterangan?: string|null}  $data
     */
    public function setoran(array $data, int $userId): CashDeposit
    {
        return DB::transaction(function () use ($data, $userId) {
            $unit = BusinessUnit::query()->find($data['business_unit_id'] ?? null);
            if (! $unit || ! $unit->aktif) {
                throw ValidationException::withMessages(['business_unit_id' => 'Unit usaha tidak ditemukan atau tidak aktif.']);
            }
            $jumlah = round((float) ($data['jumlah'] ?? 0), 2);
            if ($jumlah <= 0) {
                throw ValidationException::withMessages(['jumlah' => 'Jumlah setoran harus lebih dari Rp 0.']);
            }

            $deposit = CashDeposit::create([
                'business_unit_id' => $unit->id,
                'nomor' => $this->nomor->setoran((int) substr((string) $data['tanggal'], 0, 4)),
                'tanggal' => $data['tanggal'],
                'jumlah' => $jumlah,
                'keterangan' => blank($data['keterangan'] ?? null) ? null : trim((string) $data['keterangan']),
                'status' => 'sah',
                'created_by' => $userId,
            ]);

            $this->akuntansi->dariSetoran($deposit);

            return $deposit->fresh('unit');
        });
    }

    /**
     * @param  array{business_unit_id: int|string, product_id: int|string, tanggal: string, jenis: string, qty: mixed, alasan?: string|null}  $data
     */
    public function penyesuaianStok(array $data, int $userId): StockAdjustment
    {
        $jenis = (string) ($data['jenis'] ?? 'masuk');
        if (! in_array($jenis, ['masuk', 'keluar'], true)) {
            throw ValidationException::withMessages(['jenis' => 'Jenis penyesuaian harus masuk atau keluar.']);
        }

        return DB::transaction(function () use ($data, $jenis, $userId) {
            $product = Product::query()->lockForUpdate()->find($data['product_id'] ?? null);
            if (! $product || (int) $product->business_unit_id !== (int) ($data['business_unit_id'] ?? 0)) {
                throw ValidationException::withMessages(['product_id' => 'Produk tidak ditemukan di unit usaha ini.']);
            }
            if ($product->umkm_product_id) {
                throw ValidationException::withMessages(['product_id' => 'Produk '.$product->nama.' adalah salinan barang UMKM. Sesuaikan stok lewat Stok Opname di modul UMKM.']);
            }
            $qty = round((float) ($data['qty'] ?? 0), 2);
            if ($qty <= 0) {
                throw ValidationException::withMessages(['qty' => 'Jumlah penyesuaian harus lebih dari 0.']);
            }
            $sebelum = (float) $product->stok;
            if ($jenis === 'keluar' && $sebelum < $qty) {
                throw ValidationException::withMessages(['qty' => 'Stok tidak cukup untuk penyesuaian keluar. Sisa stok '.angka($sebelum, 2).'.']);
            }
            $sesudah = round($jenis === 'masuk' ? $sebelum + $qty : $sebelum - $qty, 2);
            $product->update(['stok' => $sesudah]);

            return StockAdjustment::create([
                'business_unit_id' => $product->business_unit_id,
                'product_id' => $product->id,
                'tanggal' => $data['tanggal'],
                'jenis' => $jenis,
                'qty' => $qty,
                'stok_sebelum' => $sebelum,
                'stok_sesudah' => $sesudah,
                'alasan' => blank($data['alasan'] ?? null) ? null : trim((string) $data['alasan']),
                'created_by' => $userId,
            ])->fresh('product');
        });
    }
}
