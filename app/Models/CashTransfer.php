<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CashTransfer extends Model
{
    protected $table = 'cash_transfers';

    protected $fillable = [
        'nomor',
        'tanggal',
        'dari_account_id',
        'ke_account_id',
        'jumlah',
        'keterangan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah' => 'decimal:2',
        ];
    }

    public function dariAkun(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'dari_account_id');
    }

    public function keAkun(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'ke_account_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function jurnal(): HasOne
    {
        return $this->hasOne(Journal::class, 'referensi_id')
            ->where('referensi_type', self::class);
    }
}
