<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryHistory extends Model
{
    protected $fillable = [
        'employee_id', 'tanggal', 'gaji_pokok_lama', 'gaji_pokok_baru',
        'komponen_lama', 'komponen_baru', 'keterangan', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'gaji_pokok_lama' => 'float',
            'gaji_pokok_baru' => 'float',
            'komponen_lama' => 'array',
            'komponen_baru' => 'array',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
