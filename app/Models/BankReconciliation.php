<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankReconciliation extends Model
{
    protected $table = 'bank_reconciliations';

    protected $fillable = [
        'nomor',
        'account_id',
        'tanggal',
        'tanggal_rekening_koran',
        'saldo_buku',
        'saldo_bank',
        'selisih',
        'catatan',
        'status',
        'created_by',
        'diselesaikan_oleh',
        'diselesaikan_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tanggal_rekening_koran' => 'date',
            'saldo_buku' => 'decimal:2',
            'saldo_bank' => 'decimal:2',
            'selisih' => 'decimal:2',
            'diselesaikan_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function penyelesai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diselesaikan_oleh');
    }

    public function statusLabel(): string
    {
        return $this->status === 'selesai' ? 'Selesai' : 'Draf';
    }

    public function statusBadge(): string
    {
        return $this->status === 'selesai' ? 'lunas' : 'menunggu';
    }
}
