<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfficeReceipt extends Model
{
    protected $table = 'office_receipts';

    protected $fillable = [
        'nomor', 'tanggal', 'item_id', 'jumlah', 'harga_satuan', 'pemasok', 'nomor_dokumen', 'keterangan', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah' => 'decimal:2',
            'harga_satuan' => 'decimal:2',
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

    public function totalNilai(): float
    {
        return round((float) $this->jumlah * (float) ($this->harga_satuan ?? 0), 2);
    }
}
