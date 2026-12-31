<?php

namespace App\Models;

use App\Support\Pengaturan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalaryComponent extends Model
{
    protected $fillable = ['kode', 'nama', 'jenis', 'nominal_default', 'aktif', 'urutan', 'keterangan'];

    protected function casts(): array
    {
        return [
            'nominal_default' => 'float',
            'aktif' => 'boolean',
        ];
    }

    public static function daftarJenis(): array
    {
        return [
            'tunjangan_tetap' => 'Tunjangan Tetap',
            'tunjangan_tidak_tetap' => 'Tunjangan Tidak Tetap',
            'potongan' => 'Potongan',
        ];
    }

    public static function pastikanDefault(): void
    {
        foreach ((array) config('payroll.komponen', []) as $row) {
            if (static::query()->where('kode', $row['kode'])->exists()) {
                continue;
            }
            $nominal = $row['default'] ?? 0;
            if (! empty($row['setting'])) {
                $nominal = Pengaturan::get($row['setting'], $nominal);
            }
            static::create([
                'kode' => $row['kode'],
                'nama' => $row['nama'],
                'jenis' => $row['jenis'],
                'nominal_default' => (float) $nominal,
                'aktif' => true,
                'urutan' => (int) ($row['urutan'] ?? 0),
                'keterangan' => null,
            ]);
        }
    }

    public function employeeComponents(): HasMany
    {
        return $this->hasMany(EmployeeComponent::class);
    }

    public function jenisLabel(): string
    {
        return static::daftarJenis()[$this->jenis] ?? ucfirst((string) $this->jenis);
    }

    public function jenisBadge(): string
    {
        return match ($this->jenis) {
            'tunjangan_tetap' => 'lunas',
            'tunjangan_tidak_tetap' => 'baru',
            default => 'permanen',
        };
    }
}
