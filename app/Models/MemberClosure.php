<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberClosure extends Model
{
    protected $fillable = [
        'member_id',
        'nomor_penutupan',
        'tanggal',
        'total_simpanan',
        'total_potongan',
        'total_dikembalikan',
        'rincian_simpanan',
        'potongan_keterangan',
        'metode',
        'alasan',
        'savings_transaction_id',
        'created_by',
        'dibuka_kembali_at',
        'alasan_aktivasi',
        'diaktifkan_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'total_simpanan' => 'decimal:2',
            'total_potongan' => 'decimal:2',
            'total_dikembalikan' => 'decimal:2',
            'rincian_simpanan' => 'array',
            'dibuka_kembali_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function savingsTransaction(): BelongsTo
    {
        return $this->belongsTo(SavingsTransaction::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pengaktif(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diaktifkan_oleh');
    }

    public function metodeLabel(): string
    {
        return $this->metode === 'transfer' ? 'Transfer Bank' : 'Tunai';
    }

    public function isDibukaKembali(): bool
    {
        return $this->dibuka_kembali_at !== null;
    }
}
