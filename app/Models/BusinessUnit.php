<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessUnit extends Model
{
    protected $fillable = ['kode', 'nama', 'jenis', 'lokasi', 'penanggung_jawab', 'aktif', 'keterangan', 'created_by'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function cashDeposits(): HasMany
    {
        return $this->hasMany(CashDeposit::class);
    }

    public function jenisLabel(): string
    {
        return ['toko' => 'Toko', 'sembako' => 'Sembako', 'jasa' => 'Jasa', 'lainnya' => 'Lainnya'][$this->jenis] ?? ucfirst((string) $this->jenis);
    }
}
