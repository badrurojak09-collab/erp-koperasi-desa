<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashBankAccount extends Model
{
    protected $table = 'cash_bank_accounts';

    protected $fillable = [
        'account_id',
        'tampil_di_menu',
        'nomor_rekening',
        'nama_pemilik',
        'bank',
    ];

    protected function casts(): array
    {
        return [
            'tampil_di_menu' => 'boolean',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
