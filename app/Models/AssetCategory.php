<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetCategory extends Model
{
    protected $fillable = ['kode', 'nama', 'umur_ekonomis', 'metode', 'keterangan'];

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    public static function daftarMetode(): array
    {
        return ['garis_lurus' => 'Garis Lurus', 'saldo_menurun' => 'Saldo Menurun (Saldo Menurun Ganda)'];
    }

    public function metodeLabel(): string
    {
        return static::daftarMetode()[$this->metode] ?? ucfirst((string) $this->metode);
    }

    public function tarifTahunan(): float
    {
        $umur = max(1, (int) $this->umur_ekonomis);

        return $this->metode === 'saldo_menurun' ? 200 / $umur : 100 / $umur;
    }
}
