<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    protected $fillable = ['business_unit_id', 'kode', 'nama', 'satuan', 'harga_beli', 'harga_jual', 'stok', 'stok_minimum', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'harga_beli' => 'decimal:2', 'harga_jual' => 'decimal:2', 'stok' => 'decimal:2', 'stok_minimum' => 'decimal:2'];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class, 'business_unit_id');
    }

    public function stokMenipis(): bool
    {
        return (float) $this->stok <= (float) $this->stok_minimum;
    }
}
