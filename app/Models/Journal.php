<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Journal extends Model
{
    protected $fillable = [
        'nomor',
        'tanggal',
        'sumber',
        'referensi',
        'referensi_type',
        'referensi_id',
        'jurnal_asal_id',
        'keterangan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public static function daftarSumber(): array
    {
        return [
            'simpanan' => 'Transaksi Simpanan',
            'pinjaman' => 'Pencairan Pinjaman',
            'pembayaran_pinjaman' => 'Pembayaran Pinjaman',
            'kas' => 'Kas Masuk/Keluar',
            'manual' => 'Jurnal Umum Manual',
            'balik' => 'Jurnal Balik',
            'saldo_awal' => 'Saldo Awal',
            'penutup' => 'Jurnal Penutup',
            'unit_usaha' => 'Unit Usaha',
            'hpp_penjualan' => 'HPP Penjualan',
            'aset' => 'Manajemen Aset',
            'perjalanan' => 'Perjalanan Kendaraan',
            'umkm' => 'UMKM',
            'penutupan_simpanan' => 'Penutupan Simpanan',
            'penggajian' => 'Penggajian',
            'transfer_kas' => 'Transfer Antar Kas/Bank',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class)->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function jurnalAsal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'jurnal_asal_id');
    }

    public function jurnalBalik(): HasOne
    {
        return $this->hasOne(Journal::class, 'jurnal_asal_id');
    }

    public function sumberLabel(): string
    {
        return static::daftarSumber()[$this->sumber] ?? ucfirst((string) $this->sumber);
    }

    public function totalDebit(): float
    {
        return round((float) $this->lines->sum('debit'), 2);
    }

    public function totalKredit(): float
    {
        return round((float) $this->lines->sum('kredit'), 2);
    }

    public function sudahDibalik(): bool
    {
        if ($this->relationLoaded('jurnalBalik')) {
            return $this->jurnalBalik !== null;
        }

        return $this->jurnalBalik()->exists();
    }
}
