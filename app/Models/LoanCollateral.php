<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoanCollateral extends Model
{
    protected $fillable = [
        'loan_id',
        'nama',
        'jenis',
        'estimasi_nilai',
        'nomor_bukti',
        'keterangan',
        'foto_path',
        'status',
        'tanggal_kembali',
        'diterima_oleh',
        'catatan_pengembalian',
        'dikembalikan_oleh',
    ];

    protected function casts(): array
    {
        return [
            'estimasi_nilai' => 'decimal:2',
            'tanggal_kembali' => 'date',
        ];
    }

    public static function daftarStatus(): array
    {
        return [
            'terpasang' => 'Terpasang',
            'tersedia' => 'Tersedia (Pinjaman Lunas)',
            'dikembalikan' => 'Dikembalikan',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function pengembali(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikembalikan_oleh');
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(LoanCollateralTransfer::class)->latest('tanggal')->latest('id');
    }

    public function statusLabel(): string
    {
        return static::daftarStatus()[$this->status] ?? ucfirst((string) $this->status);
    }

    public function tersedia(): bool
    {
        return in_array($this->status, ['tersedia'], true)
            || ($this->status === 'terpasang' && $this->loan && $this->loan->status === 'lunas');
    }

    public function bisaDialihkan(): bool
    {
        return $this->tersedia() && $this->status !== 'dikembalikan';
    }

    public function fotoUrl(): ?string
    {
        return $this->foto_path ? asset($this->foto_path) : null;
    }
}
