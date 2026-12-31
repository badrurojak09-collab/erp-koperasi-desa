<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    protected $fillable = ['business_unit_id', 'nomor', 'tanggal', 'nama_pembeli', 'total', 'total_hpp', 'bayar', 'kembalian', 'status', 'alasan_void', 'void_by', 'void_at', 'keterangan', 'created_by'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'total' => 'decimal:2', 'total_hpp' => 'decimal:2', 'bayar' => 'decimal:2', 'kembalian' => 'decimal:2', 'void_at' => 'datetime'];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(BusinessUnit::class, 'business_unit_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pembatal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'void_by');
    }

    public function isVoid(): bool
    {
        return $this->status === 'void';
    }

    public function labaKotor(): float
    {
        return round((float) $this->total - (float) $this->total_hpp, 2);
    }
}
