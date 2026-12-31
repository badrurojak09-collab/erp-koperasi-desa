<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IncomingLetter extends Model
{
    protected $fillable = [
        'nomor_agenda', 'nomor_urut', 'tahun', 'tanggal_terima', 'jenis_kode', 'pengirim',
        'nomor_surat', 'tanggal_surat', 'perihal', 'ringkasan', 'berkas_path', 'berkas_nama',
        'status_disposisi', 'arsip_permanen', 'retensi_sampai', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_terima' => 'date',
            'tanggal_surat' => 'date',
            'arsip_permanen' => 'boolean',
            'retensi_sampai' => 'date',
        ];
    }

    public function jenisSurat(): BelongsTo
    {
        return $this->belongsTo(LetterType::class, 'jenis_kode', 'kode');
    }

    public function disposisi(): HasMany
    {
        return $this->hasMany(LetterDisposition::class)->orderByDesc('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return array<string, string>
     */
    public static function daftarStatus(): array
    {
        return LetterDisposition::daftarStatus();
    }

    public function statusLabel(): string
    {
        return static::daftarStatus()[$this->status_disposisi] ?? ucfirst((string) $this->status_disposisi);
    }

    public function statusBadge(): string
    {
        return match ($this->status_disposisi) {
            'selesai' => 'selesai',
            'diproses' => 'diproses',
            default => 'baru',
        };
    }

    public function jenisNama(): string
    {
        return $this->jenisSurat?->nama ?? 'Surat Masuk';
    }

    /**
     * Samakan status surat dengan status disposisi terakhir.
     */
    public function sinkronStatusDisposisi(): void
    {
        $terakhir = $this->disposisi()->first();
        $status = $terakhir?->status ?? 'baru';

        if ($this->status_disposisi !== $status) {
            $this->forceFill(['status_disposisi' => $status])->saveQuietly();
        }
    }
}
