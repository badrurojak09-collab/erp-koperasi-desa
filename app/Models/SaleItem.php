<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    protected $fillable = ['sale_id', 'product_id', 'nama_produk', 'satuan', 'qty', 'harga', 'harga_modal', 'subtotal'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:2', 'harga' => 'decimal:2', 'harga_modal' => 'decimal:2', 'subtotal' => 'decimal:2'];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function subtotalHpp(): float
    {
        return round((float) $this->qty * (float) $this->harga_modal, 2);
    }

    public function labaKotor(): float
    {
        return round((float) $this->subtotal - $this->subtotalHpp(), 2);
    }
}
