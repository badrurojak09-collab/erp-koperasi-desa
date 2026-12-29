<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShuAllocation extends Model
{
    protected $fillable = [
        'shu_distribution_id',
        'member_id',
        'nama',
        'nomor_anggota',
        'simpanan_pokok',
        'simpanan_wajib',
        'simpanan_sukarela',
        'total_simpanan',
        'partisipasi',
        'jasa_modal',
        'jasa_anggota',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'simpanan_pokok' => 'decimal:2',
            'simpanan_wajib' => 'decimal:2',
            'simpanan_sukarela' => 'decimal:2',
            'total_simpanan' => 'decimal:2',
            'partisipasi' => 'decimal:2',
            'jasa_modal' => 'decimal:2',
            'jasa_anggota' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function distribution(): BelongsTo
    {
        return $this->belongsTo(ShuDistribution::class, 'shu_distribution_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
