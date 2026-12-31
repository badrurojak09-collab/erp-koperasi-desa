<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SavingsTransaction extends Model
{
    protected $fillable = [
        'nomor_transaksi',
        'member_id',
        'jenis',
        'jumlah',
        'tanggal',
        'keterangan',
        'rincian',
        'status',
        'koreksi_dari_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah' => 'decimal:2',
            'rincian' => 'array',
        ];
    }

    public static function daftarJenis(): array
    {
        return [
            'pokok' => 'Simpanan Pokok',
            'wajib' => 'Simpanan Wajib',
            'sukarela' => 'Simpanan Sukarela',
            'penarikan' => 'Penarikan Sukarela',
            'penutupan' => 'Penutupan Simpanan',
        ];
    }

    public static function daftarStatus(): array
    {
        return [
            'sah' => 'Sah',
            'dibatalkan' => 'Dibatalkan',
            'dikoreksi' => 'Dikoreksi',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function koreksiDari(): BelongsTo
    {
        return $this->belongsTo(self::class, 'koreksi_dari_id');
    }

    /**
     * Transaksi pengganti hasil koreksi yang sudah disetujui.
     */
    public function pengganti(): HasMany
    {
        return $this->hasMany(self::class, 'koreksi_dari_id');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(SavingsCorrection::class)->latest();
    }

    public function correctionMenunggu(): ?SavingsCorrection
    {
        return $this->corrections()->where('status', 'menunggu')->first();
    }

    public function koreksiTerakhir(): ?SavingsCorrection
    {
        return $this->corrections()->whereIn('status', ['disetujui', 'ditolak'])->first();
    }

    public function scopeSah($query)
    {
        return $query->where('status', 'sah');
    }

    public function isSah(): bool
    {
        return $this->status === 'sah';
    }

    public function isPenarikan(): bool
    {
        return in_array($this->jenis, ['penarikan', 'penutupan'], true);
    }

    public function isPenutupan(): bool
    {
        return $this->jenis === 'penutupan';
    }

    public function jenisLabel(): string
    {
        return static::daftarJenis()[$this->jenis] ?? ucfirst((string) $this->jenis);
    }

    public function statusLabel(): string
    {
        return static::daftarStatus()[$this->status] ?? ucfirst((string) $this->status);
    }

    /**
     * Nilai bertanda: setoran positif, penarikan negatif.
     */
    public function nilaiBersih(): float
    {
        return $this->isPenarikan() ? -(float) $this->jumlah : (float) $this->jumlah;
    }

    /**
     * Setoran atau penarikan berpengaruh ke saldo Sukarela?
     */
    public function menyentuhSukarela(): bool
    {
        return in_array($this->jenis, ['sukarela', 'penarikan'], true);
    }
}
