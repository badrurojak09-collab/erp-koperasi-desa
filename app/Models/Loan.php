<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Loan extends Model
{
    protected $fillable = [
        'member_id',
        'nomor_pinjaman',
        'pokok',
        'bunga_persen',
        'tenor_bulan',
        'sisa_pokok',
        'status',
        'tanggal_akad',
        'keterangan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_akad' => 'date',
            'pokok' => 'decimal:2',
            'sisa_pokok' => 'decimal:2',
            'bunga_persen' => 'decimal:2',
        ];
    }

    public static function daftarStatus(): array
    {
        return [
            'berjalan' => 'Berjalan',
            'lunas' => 'Lunas',
            'macet' => 'Macet',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function scopeBerjalan($query)
    {
        return $query->where('status', 'berjalan');
    }
}
