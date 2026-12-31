<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeComponent extends Model
{
    protected $fillable = ['employee_id', 'salary_component_id', 'nama', 'jenis', 'nominal', 'aktif'];

    protected function casts(): array
    {
        return [
            'nominal' => 'float',
            'aktif' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function master(): BelongsTo
    {
        return $this->belongsTo(SalaryComponent::class, 'salary_component_id');
    }

    public function jenisLabel(): string
    {
        return SalaryComponent::daftarJenis()[$this->jenis] ?? ucfirst((string) $this->jenis);
    }
}
