<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class UmkmProduct extends Model
{
    protected $table = 'umkm_products';

    protected $fillable = [
        'umkm_id', 'nama', 'kategori', 'satuan', 'stok',
        'harga_modal_terakhir', 'harga_modal_rata', 'harga_jual',
    ];

    protected function casts(): array
    {
        return [
            'stok' => 'decimal:2',
            'harga_modal_terakhir' => 'decimal:2',
            'harga_modal_rata' => 'decimal:2',
            'harga_jual' => 'decimal:2',
        ];
    }

    public function umkm(): BelongsTo
    {
        return $this->belongsTo(UmkmPartner::class, 'umkm_id');
    }

    public function opnames(): HasMany
    {
        return $this->hasMany(UmkmStockOpname::class, 'product_id')->orderByDesc('tanggal')->orderByDesc('id');
    }

    public function produkUnitUsaha(): HasOne
    {
        return $this->hasOne(Product::class, 'umkm_product_id');
    }

    public function margin(): float
    {
        return round((float) $this->harga_jual - (float) $this->harga_modal_rata, 2);
    }

    public function marginPersen(): float
    {
        $modal = (float) $this->harga_modal_rata;

        return $modal > 0 ? round($this->margin() / $modal * 100, 2) : 0.0;
    }

    public function nilaiStok(): float
    {
        return round((float) $this->stok * (float) $this->harga_modal_rata, 2);
    }
}
