<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    protected $fillable = [
        'nomor_anggota',
        'nik',
        'nama',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'alamat',
        'rt',
        'rw',
        'desa',
        'kecamatan',
        'pekerjaan',
        'no_hp',
        'tanggal_masuk',
        'status',
        'tanggal_keluar',
        'alasan_keluar',
        'foto_path',
        'catatan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_masuk' => 'date',
            'tanggal_keluar' => 'date',
        ];
    }

    public static function daftarStatus(): array
    {
        return [
            'aktif' => 'Aktif',
            'nonaktif' => 'Nonaktif',
            'keluar' => 'Keluar',
        ];
    }

    public static function daftarJenisKelamin(): array
    {
        return [
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function savingsTransactions(): HasMany
    {
        return $this->hasMany(SavingsTransaction::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function closures(): HasMany
    {
        return $this->hasMany(MemberClosure::class)->latest('tanggal')->latest('id');
    }

    public function closureTerakhir(): ?MemberClosure
    {
        return $this->closures()->first();
    }

    public function isAktif(): bool
    {
        return $this->status === 'aktif';
    }

    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        if (blank($kata)) {
            return $query;
        }

        $pola = '%'.str_replace(['%', '_'], ['\%', '\_'], trim($kata)).'%';

        return $query->where(function (Builder $q) use ($pola) {
            $q->where('nama', 'like', $pola)
                ->orWhere('nik', 'like', $pola)
                ->orWhere('nomor_anggota', 'like', $pola)
                ->orWhere('no_hp', 'like', $pola)
                ->orWhere('desa', 'like', $pola);
        });
    }

    public function statusLabel(): string
    {
        return static::daftarStatus()[$this->status] ?? ucfirst((string) $this->status);
    }

    public function jenisKelaminLabel(): string
    {
        return static::daftarJenisKelamin()[$this->jenis_kelamin] ?? (string) $this->jenis_kelamin;
    }

    public function usia(): ?int
    {
        return $this->tanggal_lahir?->age;
    }

    public function fotoUrl(): ?string
    {
        return $this->foto_path ? asset($this->foto_path) : null;
    }

    public function inisial(): string
    {
        $kata = preg_split('/\s+/', trim($this->nama)) ?: [];
        $awal = '';
        foreach (array_slice($kata, 0, 2) as $k) {
            $awal .= mb_strtoupper(mb_substr($k, 0, 1));
        }

        return $awal !== '' ? $awal : 'A';
    }
}
