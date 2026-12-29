<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PeriodClosing extends Model
{
    protected $fillable = [
        'tahun',
        'tanggal_mulai',
        'tanggal_selesai',
        'catatan',
        'jurnal_penutup_id',
        'ditutup_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function jurnalPenutup(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'jurnal_penutup_id');
    }

    public function penutup(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditutup_oleh');
    }
}
