<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengajuan koreksi atau pembatalan transaksi simpanan.
 * Transaksi asal tidak dihapus; perubahan berlaku setelah disetujui ketua/super admin.
 */
class SavingsCorrection extends Model
{
    protected $fillable = [
        'savings_transaction_id',
        'tipe',
        'alasan',
        'data_baru',
        'status',
        'diajukan_oleh',
        'diputuskan_oleh',
        'diputuskan_at',
        'catatan_keputusan',
    ];

    protected function casts(): array
    {
        return [
            'data_baru' => 'array',
            'diputuskan_at' => 'datetime',
        ];
    }

    public static function daftarTipe(): array
    {
        return [
            'pembatalan' => 'Pembatalan',
            'koreksi' => 'Koreksi data',
        ];
    }

    public static function daftarStatus(): array
    {
        return [
            'menunggu' => 'Menunggu persetujuan',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(SavingsTransaction::class, 'savings_transaction_id');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    public function tipeLabel(): string
    {
        return static::daftarTipe()[$this->tipe] ?? ucfirst((string) $this->tipe);
    }

    public function statusLabel(): string
    {
        return static::daftarStatus()[$this->status] ?? ucfirst((string) $this->status);
    }

    public function dataBaru(string $key, mixed $default = null): mixed
    {
        return $this->data_baru[$key] ?? $default;
    }
}
