<?php

namespace App\Services;

use App\Models\BusinessUnit;
use App\Models\CashDeposit;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockAdjustment;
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

            foreach ((array) ($data['items'] ?? []) as $i => $row) {
                $qty = round((float) ($row['qty'] ?? 0), 2);
                if ($qty <= 0) {
                    continue;
                }
                $product = Product::query()->lockForUpdate()->find($row['product_id'] ?? null);
                if (! $product || ! $product->aktif || (int) $product->business_unit_id !== (int) $unit->id) {
                    throw ValidationException::withMessages(['items' => 'Baris '.($i + 1).': produk tidak ditemukan atau tidak aktif di unit usaha ini.']);
                }
                if ((float) $product->stok < $qty) {
                    throw ValidationException::withMessages([
                        'items' => 'Stok '.$product->nama.' tidak cukup. Sisa stok '.angka($product->stok, 2).' '.$product->satuan.', diminta '.angka($qty, 2).' '.$product->satuan.'.',
                    ]);
                }

                $harga = round((float) $product->harga_jual, 2);
                $subtotal = round($qty * $harga, 2);
                $total += $subtotal;

                $items[] = [
                    'product_id' => $product->id,
                    'nama_produk' => $product->nama,
                    'satuan' => $product->satuan,
                    'qty' => $qty,
                    'harga' => $harga,
                    'subtotal' => $subtotal,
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
                'bayar' => $bayar,
                'kembalian' => round($bayar - $total, 2),
                'status' => 'sah',
                'keterangan' => blank($data['keterangan'] ?? null) ? null : trim((string) $data['keterangan']),
                'created_by' => $userId,
            ]);

            foreach ($items as $item) {
                $sale->items()->create($item);
                Product::query()->whereKey($item['product_id'])->decrement('stok', $item['qty']);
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
                Product::query()->whereKey($item['product_id'])->update([
                    'harga_beli' => $item['harga'],
                ]);
                Product::query()->whereKey($item['product_id'])->increment('stok', $item['qty']);
            }

            $purchase = $purchase->fresh(['items', 'unit']);
            $this->akuntansi->dariPembelian($purchase);

            return $purchase;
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
