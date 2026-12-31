<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutgoingLetter extends Model
{
    protected $fillable = [
        'nomor', 'nomor_urut', 'tahun', 'jenis', 'kode_klasifikasi', 'tanggal_surat',
        'perihal', 'tujuan_tipe', 'tujuan', 'isi', 'tembusan', 'penandatangan_id',
        'penandatangan_nama', 'penandatangan_jabatan', 'penandatangan_nip',
        'lampiran_path', 'lampiran_nama', 'status', 'tanggal_kirim',
        'ditandatangani_at', 'ditandatangani_oleh', 'arsip_permanen', 'retensi_sampai', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_surat' => 'date',
            'tanggal_kirim' => 'date',
            'ditandatangani_at' => 'datetime',
            'arsip_permanen' => 'boolean',
            'retensi_sampai' => 'date',
        ];
    }

    public function jenisSurat(): BelongsTo
    {
        return $this->belongsTo(LetterType::class, 'jenis', 'kode');
    }

    public function penandatangan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penandatangan_id');
    }

    public function penandatanganUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditandatangani_oleh');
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
        return [
            'draf' => 'Draf',
            'ditandatangani' => 'Ditandatangani',
            'terkirim' => 'Terkirim',
            'diarsipkan' => 'Diarsipkan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function daftarTujuan(): array
    {
        return [
            'anggota' => 'Anggota',
            'pengurus' => 'Pengurus',
            'instansi' => 'Instansi Luar',
            'lainnya' => 'Teks Bebas',
        ];
    }

    public function statusLabel(): string
    {
        return static::daftarStatus()[$this->status] ?? $this->status;
    }

    public function statusBadge(): string
    {
        return match ($this->status) {
            'draf' => 'menunggu',
            'ditandatangani' => 'ditandatangani',
            'terkirim' => 'terkirim',
            'diarsipkan' => 'diarsipkan',
            default => 'menunggu',
        };
    }

    public function jenisNama(): string
    {
        return $this->jenisSurat?->nama ?? ucfirst(str_replace('_', ' ', (string) $this->jenis));
    }

    public function tujuanTipeLabel(): string
    {
        return static::daftarTujuan()[$this->tujuan_tipe] ?? 'Teks Bebas';
    }

    public function bisaDitandatangani(): bool
    {
        return $this->status === 'draf';
    }

    public function bisaDikirim(): bool
    {
        return $this->status === 'ditandatangani';
    }
}
