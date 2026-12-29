<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanPayment extends Model
{
    protected $fillable = [
        'loan_id',
        'nomor_kwitansi',
        'tanggal_bayar',
        'jenis',
        'jumlah',
        'pokok_dibayar',
        'bunga_dibayar',
        'denda_dibayar',
        'keterangan',
        'rincian',
        'status',
        'alasan_pembatalan',
        'dibatalkan_oleh',
        'dibatalkan_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_bayar' => 'date',
            'dibatalkan_at' => 'datetime',
            'jumlah' => 'decimal:2',
            'pokok_dibayar' => 'decimal:2',
            'bunga_dibayar' => 'decimal:2',
            'denda_dibayar' => 'decimal:2',
            'rincian' => 'array',
        ];
    }

    public static function daftarJenis(): array
    {
        return [
            'angsuran' => 'Pembayaran Angsuran',
            'pelunasan' => 'Pelunasan Dipercepat',
        ];
    }

    public static function daftarStatus(): array
    {
        return [
            'sah' => 'Sah',
            'dibatalkan' => 'Dibatalkan',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pembatal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }

    public function jenisLabel(): string
    {
        return static::daftarJenis()[$this->jenis] ?? ucfirst((string) $this->jenis);
    }

    public function statusLabel(): string
    {
        return static::daftarStatus()[$this->status] ?? ucfirst((string) $this->status);
    }

    public function isSah(): bool
    {
        return $this->status === 'sah';
    }
}
