<?php

namespace App\Models;

use App\Services\NotifikasiService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaMessage extends Model
{
    protected $fillable = [
        'jenis',
        'tanggal',
        'member_id',
        'loan_id',
        'loan_installment_id',
        'nomor_tujuan',
        'nama_penerima',
        'pesan',
        'referensi',
        'status',
        'dikirim_at',
        'ditandai_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'dikirim_at' => 'datetime',
        ];
    }

    public static function daftarStatus(): array
    {
        return [
            'antre' => 'Antre',
            'terkirim' => 'Terkirim',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function installment(): BelongsTo
    {
        return $this->belongsTo(LoanInstallment::class, 'loan_installment_id');
    }

    public function penanda(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditandai_oleh');
    }

    public function statusLabel(): string
    {
        return static::daftarStatus()[$this->status] ?? ucfirst((string) $this->status);
    }

    public function jenisLabel(): string
    {
        return NotifikasiService::daftarJenis()[$this->jenis] ?? ucfirst((string) $this->jenis);
    }
}
