<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    protected $fillable = ['business_unit_id', 'umkm_product_id', 'kode', 'nama', 'satuan', 'harga_beli', 'harga_modal', 'harga_jual', 'stok', 'stok_minimum', 'aktif'];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'harga_beli' => 'decimal:2',
            'harga_modal' => 'decimal:2',
            'harga_jual' => 'decimal:2',
            'stok' => 'decimal:2',
            'stok_minimum' => 'decimal:2',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class, 'business_unit_id');
    }

    public function umkmProduct(): BelongsTo
    {
        return $this->belongsTo(UmkmProduct::class, 'umkm_product_id');
    }

    public function stokMenipis(): bool
    {
        return (float) $this->stok <= (float) $this->stok_minimum;
    }

    /**
     * Harga modal yang dipakai untuk HPP: harga modal rata-rata bila ada, jika tidak harga beli.
     */
    public function hargaModalPakai(): float
    {
        $modal = (float) $this->harga_modal;

        return $modal > 0 ? $modal : (float) $this->harga_beli;
    }
}
