<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanInstallment extends Model
{
    protected $fillable = [
        'loan_id',
        'ke',
        'tanggal_jatuh_tempo',
        'pokok',
        'bunga',
        'total',
        'pokok_dibayar',
        'bunga_dibayar',
        'denda',
        'denda_dibayar',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_jatuh_tempo' => 'date',
            'pokok' => 'decimal:2',
            'bunga' => 'decimal:2',
            'total' => 'decimal:2',
            'pokok_dibayar' => 'decimal:2',
            'bunga_dibayar' => 'decimal:2',
            'denda' => 'decimal:2',
            'denda_dibayar' => 'decimal:2',
        ];
    }

    public static function daftarStatus(): array
    {
        return [
            'belum' => 'Belum Bayar',
            'lunas' => 'Lunas',
            'terlambat' => 'Terlambat',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function terbayarPokokBunga(): float
    {
        return round((float) $this->pokok_dibayar + (float) $this->bunga_dibayar, 2);
    }

    public function sisaPokokBunga(): float
    {
        return round(max(0, (float) $this->total - $this->terbayarPokokBunga()), 2);
    }

    public function lunasPokokBunga(): bool
    {
        return $this->sisaPokokBunga() <= 0.01;
    }

    public function statusLabel(): string
    {
        return static::daftarStatus()[$this->status] ?? ucfirst((string) $this->status);
    }
}
