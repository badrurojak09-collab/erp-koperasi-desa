<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    protected $fillable = [
        'asset_category_id', 'kode', 'nama', 'merek_tipe', 'nomor_polisi', 'tanggal_perolehan', 'harga_perolehan', 'nilai_sisa',
        'umur_ekonomis', 'metode', 'lokasi', 'penanggung_jawab', 'status', 'keterangan', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_perolehan' => 'date',
            'harga_perolehan' => 'decimal:2',
            'nilai_sisa' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(AssetCategory::class, 'asset_category_id');
    }

    public function depreciations(): HasMany
    {
        return $this->hasMany(AssetDepreciation::class)->orderBy('periode');
    }

    public function mutations(): HasMany
    {
        return $this->hasMany(AssetMutation::class)->orderBy('tanggal');
    }

    public function trips(): HasMany
    {
        return $this->hasMany(AssetTrip::class)->orderByDesc('tanggal_keluar')->orderByDesc('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function daftarMetode(): array
    {
        return AssetCategory::daftarMetode();
    }

    public static function daftarStatus(): array
    {
        return ['aktif' => 'Aktif', 'dijual' => 'Dijual', 'dihapus' => 'Dihapus', 'rusak' => 'Rusak'];
    }

    public function metodeLabel(): string
    {
        return static::daftarMetode()[$this->metode] ?? ucfirst((string) $this->metode);
    }

    public function statusLabel(): string
    {
        return static::daftarStatus()[$this->status] ?? ucfirst((string) $this->status);
    }

    public function totalPenyusutan(): float
    {
        return round((float) $this->depreciations->sum('beban'), 2);
    }

    public function nilaiBuku(): float
    {
        return round((float) $this->harga_perolehan - $this->totalPenyusutan(), 2);
    }
}
