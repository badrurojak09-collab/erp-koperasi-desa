<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanCollateralTransfer extends Model
{
    protected $fillable = [
        'loan_collateral_id',
        'dari_loan_id',
        'ke_loan_id',
        'jenis',
        'tanggal',
        'alasan',
        'catatan',
        'petugas_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function collateral(): BelongsTo
    {
        return $this->belongsTo(LoanCollateral::class, 'loan_collateral_id');
    }

    public function dariLoan(): BelongsTo
    {
        return $this->belongsTo(Loan::class, 'dari_loan_id');
    }

    public function keLoan(): BelongsTo
    {
        return $this->belongsTo(Loan::class, 'ke_loan_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function isPengembalian(): bool
    {
        return $this->jenis === 'pengembalian';
    }
}
