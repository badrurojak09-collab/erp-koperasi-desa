<?php

namespace App\Models;

use App\Support\Pengaturan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetTrip extends Model
{
    protected $table = 'asset_trips';

    protected $fillable = [
        'asset_id', 'nomor', 'tanggal_keluar', 'jam_keluar', 'tanggal_kembali', 'jam_kembali',
        'tujuan', 'keperluan', 'driver_nama', 'km_berangkat', 'km_kembali', 'jarak_tempuh',
        'biaya', 'keterangan', 'ketua_nama', 'manager_nama', 'status', 'selesai_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_keluar' => 'date',
            'tanggal_kembali' => 'date',
            'km_berangkat' => 'decimal:2',
            'km_kembali' => 'decimal:2',
            'jarak_tempuh' => 'decimal:2',
            'biaya' => 'decimal:2',
            'selesai_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function daftarStatus(): array
    {
        return ['jalan' => 'Di Jalan', 'selesai' => 'Selesai'];
    }

    public function statusLabel(): string
    {
        return static::daftarStatus()[$this->status] ?? ucfirst((string) $this->status);
    }

    public function isSelesai(): bool
    {
        return $this->status === 'selesai';
    }

    public function jarakTempuh(): float
    {
        if ($this->jarak_tempuh !== null) {
            return round((float) $this->jarak_tempuh, 2);
        }
        if ($this->km_berangkat !== null && $this->km_kembali !== null) {
            return round((float) $this->km_kembali - (float) $this->km_berangkat, 2);
        }

        return 0.0;
    }

    public function ketuaNama(): string
    {
        return $this->ketua_nama ?: (string) Pengaturan::get('ketua_nama', 'Ketua Koperasi');
    }

    public function managerNama(): string
    {
        return $this->manager_nama ?: '-';
    }
}
