<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UmkmPayment extends Model
{
    protected $table = 'umkm_payments';

    protected $fillable = [
        'nomor_kwitansi', 'receipt_id', 'umkm_id', 'tanggal', 'jumlah',
        'metode', 'catatan', 'created_by',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'jumlah' => 'decimal:2'];
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(UmkmGoodsReceipt::class, 'receipt_id');
    }

    public function umkm(): BelongsTo
    {
        return $this->belongsTo(UmkmPartner::class, 'umkm_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function metodeLabel(): string
    {
        return match ($this->metode) {
            'transfer' => 'Transfer',
            default => 'Tunai',
        };
    }
}
