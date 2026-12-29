<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShuDistribution extends Model
{
    protected $fillable = [
        'tahun',
        'status',
        'total_pendapatan',
        'total_beban',
        'total_shu',
        'persen',
        'hasil',
        'dihitung_oleh',
        'difinalisasi_oleh',
        'difinalisasi_at',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'total_pendapatan' => 'decimal:2',
            'total_beban' => 'decimal:2',
            'total_shu' => 'decimal:2',
            'persen' => 'array',
            'hasil' => 'array',
            'difinalisasi_at' => 'datetime',
        ];
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(ShuAllocation::class)->orderBy('nama');
    }

    public function penghitung(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dihitung_oleh');
    }

    public function pemfinalisasi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'difinalisasi_oleh');
    }

    public function isFinal(): bool
    {
        return $this->status === 'final';
    }

    public function statusLabel(): string
    {
        return $this->isFinal() ? 'Final' : 'Draf';
    }
}
