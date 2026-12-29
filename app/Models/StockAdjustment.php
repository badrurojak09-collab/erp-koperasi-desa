<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAdjustment extends Model
{
    protected $fillable = ['business_unit_id', 'product_id', 'tanggal', 'jenis', 'qty', 'stok_sebelum', 'stok_sesudah', 'alasan', 'created_by'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'qty' => 'decimal:2', 'stok_sebelum' => 'decimal:2', 'stok_sesudah' => 'decimal:2'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class, 'business_unit_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
