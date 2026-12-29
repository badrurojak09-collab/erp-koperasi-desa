<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetMutation extends Model
{
    protected $fillable = ['asset_id', 'tanggal', 'jenis', 'keterangan', 'biaya', 'lokasi_baru', 'nilai_jual', 'journal_id', 'created_by'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'biaya' => 'decimal:2', 'nilai_jual' => 'decimal:2'];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function daftarJenis(): array
    {
        return ['perbaikan' => 'Perbaikan & Pemeliharaan', 'pindah_lokasi' => 'Pindah Lokasi', 'disposal' => 'Disposal / Penghapusan'];
    }

    public function jenisLabel(): string
    {
        return static::daftarJenis()[$this->jenis] ?? ucfirst((string) $this->jenis);
    }
}
