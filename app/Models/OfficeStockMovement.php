<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class OfficeStockMovement extends Model
{
    protected $table = 'office_stock_movements';

    protected $fillable = [
        'tanggal', 'item_id', 'jenis', 'nomor', 'referensi_type', 'referensi_id',
        'jumlah_masuk', 'jumlah_keluar', 'stok_sebelum', 'stok_sesudah', 'keterangan', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah_masuk' => 'decimal:2',
            'jumlah_keluar' => 'decimal:2',
            'stok_sebelum' => 'decimal:2',
            'stok_sesudah' => 'decimal:2',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function daftarJenis(): array
    {
        return [
            'masuk' => 'Penerimaan',
            'keluar' => 'Pengeluaran',
            'penyesuaian' => 'Koreksi Stok',
        ];
    }

    public function jenisLabel(): string
    {
        return static::daftarJenis()[$this->jenis] ?? ucfirst((string) $this->jenis);
    }

    public function jenisBadge(): string
    {
        return match ($this->jenis) {
            'masuk' => 'lunas',
            'keluar' => 'menunggu',
            default => 'aktif',
        };
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(OfficeItem::class, 'item_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function referensi(): MorphTo
    {
        return $this->morphTo();
    }
}
