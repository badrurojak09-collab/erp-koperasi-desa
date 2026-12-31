<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends Model
{
    protected $fillable = [
        'member_id',
        'nomor_pinjaman',
        'pokok',
        'bunga_persen',
        'jenis_bunga',
        'tujuan',
        'agunan',
        'agunan_path',
        'tenor_bulan',
        'tanggal_pengajuan',
        'tanggal_mulai',
        'sisa_pokok',
        'total_dicairkan',
        'total_bunga',
        'total_bayar',
        'status',
        'tanggal_akad',
        'keterangan',
        'created_by',
        'diajukan_oleh',
        'diperiksa_oleh',
        'diperiksa_at',
        'catatan_pemeriksaan',
        'disetujui_oleh',
        'disetujui_at',
        'alasan_penolakan',
        'diputuskan_oleh',
        'diputuskan_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_akad' => 'date',
            'tanggal_pengajuan' => 'date',
            'tanggal_mulai' => 'date',
            'diperiksa_at' => 'datetime',
            'disetujui_at' => 'datetime',
            'diputuskan_at' => 'datetime',
            'pokok' => 'decimal:2',
            'sisa_pokok' => 'decimal:2',
            'total_dicairkan' => 'decimal:2',
            'total_bunga' => 'decimal:2',
            'total_bayar' => 'decimal:2',
            'bunga_persen' => 'decimal:2',
        ];
    }

    public static function daftarStatus(): array
    {
        return [
            'diajukan' => 'Diajukan',
            'diperiksa' => 'Diperiksa Bendahara',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            'berjalan' => 'Berjalan',
            'lunas' => 'Lunas',
            'macet' => 'Macet',
        ];
    }

    public static function daftarJenisBunga(): array
    {
        return [
            'flat' => 'Bunga Flat',
            'efektif' => 'Bunga Efektif (Menurun)',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function pemeriksa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperiksa_oleh');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    public function installments(): HasMany
    {
        return $this->hasMany(LoanInstallment::class)->orderBy('ke');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(LoanPayment::class)->latest('tanggal_bayar')->latest('id');
    }

    public function disbursements(): HasMany
    {
        return $this->hasMany(LoanDisbursement::class)->oldest('tanggal')->oldest('id');
    }

    public function collaterals(): HasMany
    {
        return $this->hasMany(LoanCollateral::class)->latest('id');
    }

    public function restructurings(): HasMany
    {
        return $this->hasMany(LoanRestructuring::class)->latest('tanggal')->latest('id');
    }

    public function sisaBelumDicairkan(): float
    {
        return round(max(0, (float) $this->pokok - (float) $this->total_dicairkan), 2);
    }

    public function bisaDicairkan(): bool
    {
        return in_array($this->status, ['disetujui', 'berjalan'], true) && $this->sisaBelumDicairkan() > 0.01;
    }

    public function scopeBerjalan($query)
    {
        return $query->where('status', 'berjalan');
    }

    public function scopeAktif($query)
    {
        return $query->whereIn('status', ['berjalan', 'lunas']);
    }

    public function scopeBisaDicairkan($query)
    {
        return $query->whereIn('status', ['disetujui', 'berjalan']);
    }

    public function isPengajuan(): bool
    {
        return in_array($this->status, ['diajukan', 'diperiksa'], true);
    }

    public function isBerjalan(): bool
    {
        return $this->status === 'berjalan';
    }

    public function bisaDiperiksa(): bool
    {
        return $this->status === 'diajukan';
    }

    public function bisaDisetujui(): bool
    {
        return $this->status === 'diperiksa';
    }

    public function isLunas(): bool
    {
        return $this->status === 'lunas';
    }

    public function statusLabel(): string
    {
        return static::daftarStatus()[$this->status] ?? ucfirst((string) $this->status);
    }

    public function jenisBungaLabels(): string
    {
        return static::daftarJenisBunga()[$this->jenis_bunga] ?? ucfirst((string) $this->jenis_bunga);
    }

    public function punyaJadwal(): bool
    {
        return $this->installments()->exists();
    }
}
