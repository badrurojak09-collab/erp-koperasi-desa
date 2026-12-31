<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfficeItem extends Model
{
    protected $table = 'office_items';

    protected $fillable = [
        'kode', 'nama', 'kategori', 'satuan', 'stok_minimum', 'stok', 'lokasi', 'keterangan', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'stok_minimum' => 'decimal:2',
            'stok' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function daftarKategori(): array
    {
        return [
            'atk' => 'ATK',
            'perlengkapan' => 'Perlengkapan',
            'elektronik' => 'Elektronik',
            'lainnya' => 'Lainnya',
        ];
    }

    public function kategoriLabel(): string
    {
        return static::daftarKategori()[$this->kategori] ?? ucfirst((string) $this->kategori);
    }

    public function kategoriBadge(): string
    {
        return match ($this->kategori) {
            'atk' => 'aktif',
            'perlengkapan' => 'menunggu',
            'elektronik' => 'lunas',
            default => 'nonaktif',
        };
    }

    public function stokRendah(): bool
    {
        return (float) $this->stok < (float) $this->stok_minimum;
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(OfficeReceipt::class, 'item_id');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(OfficeRequest::class, 'item_id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(OfficeIssue::class, 'item_id');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(OfficeStockAdjustment::class, 'item_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(OfficeStockMovement::class, 'item_id');
    }
}
