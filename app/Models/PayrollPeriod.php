<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class PayrollPeriod extends Model
{
    protected $fillable = [
        'bulan', 'tahun', 'status', 'catatan', 'dihitung_oleh', 'dihitung_at',
        'difinalisasi_oleh', 'difinalisasi_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'tahun' => 'integer',
            'dihitung_at' => 'datetime',
            'difinalisasi_at' => 'datetime',
        ];
    }

    public static function daftarStatus(): array
    {
        return ['draf' => 'Draf', 'final' => 'Final', 'dibayar' => 'Dibayar'];
    }

    public static function daftarBulan(): array
    {
        $hasil = [];
        for ($i = 1; $i <= 12; $i++) {
            $hasil[$i] = Carbon::create(2000, $i, 1)->locale('id')->translatedFormat('F');
        }

        return $hasil;
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayrollItem::class)->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PayrollPayment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function penghitung(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dihitung_oleh');
    }

    public function pemfinalisasi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'difinalisasi_oleh');
    }

    public function nama(): string
    {
        $bulan = static::daftarBulan()[$this->bulan] ?? (string) $this->bulan;

        return $bulan.' '.$this->tahun;
    }

    public function statusLabel(): string
    {
        return static::daftarStatus()[$this->status] ?? ucfirst((string) $this->status);
    }

    public function statusBadge(): string
    {
        return match ($this->status) {
            'draf' => 'menunggu',
            'final' => 'proses',
            default => 'lunas',
        };
    }

    public function tanggalMulai(): Carbon
    {
        return Carbon::create($this->tahun, $this->bulan, 1)->startOfDay();
    }

    public function tanggalAkhir(): Carbon
    {
        return Carbon::create($this->tahun, $this->bulan, 1)->endOfMonth()->startOfDay();
    }

    public function isDraf(): bool
    {
        return $this->status === 'draf';
    }

    public function isFinal(): bool
    {
        return $this->status === 'final';
    }

    public function isDibayar(): bool
    {
        return $this->status === 'dibayar';
    }
}
