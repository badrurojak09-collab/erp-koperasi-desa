<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfficeRequest extends Model
{
    protected $table = 'office_requests';

    protected $fillable = [
        'nomor', 'tanggal', 'unit', 'item_id', 'jumlah', 'keperluan', 'status',
        'alasan_penolakan', 'disetujui_oleh', 'disetujui_at',
        'diserahkan_oleh', 'diserahkan_at', 'nama_penerima', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah' => 'decimal:2',
            'disetujui_at' => 'datetime',
            'diserahkan_at' => 'datetime',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function daftarStatus(): array
    {
        return [
            'diajukan' => 'Diajukan',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            'diserahkan' => 'Diserahkan',
        ];
    }

    public function statusLabel(): string
    {
        return static::daftarStatus()[$this->status] ?? ucfirst((string) $this->status);
    }

    public function statusBadge(): string
    {
        return match ($this->status) {
            'diajukan' => 'menunggu',
            'disetujui' => 'aktif',
            'ditolak' => 'nonaktif',
            'diserahkan' => 'lunas',
            default => 'nonaktif',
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

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function penyerah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diserahkan_oleh');
    }

    public function bolehDisetujui(): bool
    {
        return $this->status === 'diajukan';
    }

    public function bolehDiserahkan(): bool
    {
        return $this->status === 'disetujui';
    }
}
