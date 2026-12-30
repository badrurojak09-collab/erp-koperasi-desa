<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UmkmGoodsReceipt extends Model
{
    protected $table = 'umkm_goods_receipts';

    protected $fillable = [
        'nomor', 'tanggal', 'umkm_id', 'total', 'bayar_langsung', 'metode_bayar',
        'catatan', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'total' => 'decimal:2',
            'bayar_langsung' => 'decimal:2',
        ];
    }

    public function umkm(): BelongsTo
    {
        return $this->belongsTo(UmkmPartner::class, 'umkm_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(UmkmGoodsReceiptItem::class, 'receipt_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(UmkmPayment::class, 'receipt_id')->orderBy('tanggal')->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function daftarStatus(): array
    {
        return [
            'belum_bayar' => 'Belum Bayar',
            'sebagian' => 'Sebagian',
            'lunas' => 'Lunas',
        ];
    }

    public function paidTotal(): float
    {
        $this->loadMissing('payments');

        return round((float) $this->bayar_langsung + (float) $this->payments->sum('jumlah'), 2);
    }

    public function sisa(): float
    {
        return round(max(0.0, (float) $this->total - $this->paidTotal()), 2);
    }

    public function status(): string
    {
        if ($this->sisa() <= 0.005) {
            return 'lunas';
        }

        return $this->paidTotal() > 0.005 ? 'sebagian' : 'belum_bayar';
    }

    public function statusLabel(): string
    {
        return static::daftarStatus()[$this->status()] ?? ucfirst($this->status());
    }

    public function metodeBayarLabel(): string
    {
        return match ($this->metode_bayar) {
            'tunai' => 'Tunai',
            'transfer' => 'Transfer',
            default => '-',
        };
    }
}
