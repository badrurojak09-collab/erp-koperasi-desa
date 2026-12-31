<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfficeStockAdjustment extends Model
{
    protected $table = 'office_stock_adjustments';

    protected $fillable = [
        'nomor', 'tanggal', 'item_id', 'stok_sistem', 'stok_fisik', 'selisih', 'alasan', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'stok_sistem' => 'decimal:2',
            'stok_fisik' => 'decimal:2',
            'selisih' => 'decimal:2',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(OfficeItem::class, 'item_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
