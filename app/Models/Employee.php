<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $fillable = [
        'user_id', 'nama', 'nip', 'jabatan', 'unit', 'tanggal_masuk', 'tanggal_keluar',
        'no_hp', 'status', 'npwp', 'bank_nama', 'bank_rekening', 'gaji_pokok',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date',
            'tanggal_keluar' => 'date',
            'gaji_pokok' => 'float',
        ];
    }

    public static function daftarJabatan(): array
    {
        return [
            'ketua' => 'Ketua',
            'sekretaris' => 'Sekretaris',
            'bendahara' => 'Bendahara',
            'manager' => 'Manajer',
            'karyawan' => 'Karyawan',
            'kasir' => 'Kasir',
            'petugas_unit_usaha' => 'Petugas Unit Usaha',
            'lainnya' => 'Lainnya',
        ];
    }

    public static function daftarStatus(): array
    {
        return ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function components(): HasMany
    {
        return $this->hasMany(EmployeeComponent::class);
    }

    public function salaryHistories(): HasMany
    {
        return $this->hasMany(SalaryHistory::class)->orderByDesc('tanggal')->orderByDesc('id');
    }

    public function payrollItems(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }

    public function jabatanLabel(): string
    {
        return static::daftarJabatan()[$this->jabatan] ?? ucfirst((string) $this->jabatan);
    }

    public function statusLabel(): string
    {
        return static::daftarStatus()[$this->status] ?? ucfirst((string) $this->status);
    }

    public function statusBadge(): string
    {
        return $this->status === 'aktif' ? 'lunas' : 'nonaktif';
    }

    public function inisial(): string
    {
        $kata = preg_split('/\s+/', trim((string) $this->nama)) ?: [];
        $huruf = '';
        foreach (array_slice($kata, 0, 2) as $k) {
            $huruf .= mb_strtoupper(mb_substr($k, 0, 1));
        }

        return $huruf !== '' ? $huruf : 'P';
    }
}
