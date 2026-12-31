<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PayrollItem extends Model
{
    protected $fillable = [
        'payroll_period_id', 'employee_id', 'gaji_pokok', 'total_tunjangan_tetap',
        'total_tunjangan_tidak_tetap', 'total_pendapatan', 'total_potongan', 'gaji_bersih',
        'rincian_pendapatan', 'rincian_potongan', 'catatan', 'dibayar', 'tanggal_bayar',
        'metode_pembayaran', 'catatan_pembayaran', 'dibayar_oleh', 'dibayar_at',
    ];

    protected function casts(): array
    {
        return [
            'gaji_pokok' => 'float',
            'total_tunjangan_tetap' => 'float',
            'total_tunjangan_tidak_tetap' => 'float',
            'total_pendapatan' => 'float',
            'total_potongan' => 'float',
            'gaji_bersih' => 'float',
            'rincian_pendapatan' => 'array',
            'rincian_potongan' => 'array',
            'dibayar' => 'boolean',
            'tanggal_bayar' => 'date',
            'dibayar_at' => 'datetime',
        ];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'payroll_period_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PayrollPayment::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(PayrollPayment::class);
    }

    public function pembayar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibayar_oleh');
    }

    public function statusBayarLabel(): string
    {
        return $this->dibayar ? 'Dibayar' : 'Belum dibayar';
    }

    public function metodeLabel(): string
    {
        return PayrollPayment::daftarMetode()[$this->metode_pembayaran] ?? '-';
    }
}
