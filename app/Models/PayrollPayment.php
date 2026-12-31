<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollPayment extends Model
{
    protected $fillable = [
        'payroll_period_id', 'payroll_item_id', 'nomor', 'tanggal', 'metode', 'jumlah', 'catatan', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah' => 'float',
        ];
    }

    public static function daftarMetode(): array
    {
        return ['tunai' => 'Tunai', 'transfer' => 'Transfer'];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'payroll_period_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(PayrollItem::class, 'payroll_item_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function metodeLabel(): string
    {
        return static::daftarMetode()[$this->metode] ?? ucfirst((string) $this->metode);
    }
}
