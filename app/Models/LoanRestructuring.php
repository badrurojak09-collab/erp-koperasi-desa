<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanRestructuring extends Model
{
    protected $fillable = [
        'loan_id',
        'tanggal',
        'tenor_lama',
        'tenor_baru',
        'jenis_bunga_lama',
        'jenis_bunga_baru',
        'bunga_lama',
        'bunga_baru',
        'alasan',
        'catatan',
        'status',
        'snapshot_sebelum',
        'snapshot_sesudah',
        'diajukan_oleh',
        'diputuskan_oleh',
        'diputuskan_at',
        'alasan_penolakan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'bunga_lama' => 'decimal:2',
            'bunga_baru' => 'decimal:2',
            'snapshot_sebelum' => 'array',
            'snapshot_sesudah' => 'array',
            'diputuskan_at' => 'datetime',
        ];
    }

    public static function daftarStatus(): array
    {
        return [
            'menunggu' => 'Menunggu Persetujuan',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    public function statusLabel(): string
    {
        return static::daftarStatus()[$this->status] ?? ucfirst((string) $this->status);
    }
}
