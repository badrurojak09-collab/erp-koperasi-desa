<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LetterType extends Model
{
    protected $fillable = ['kode', 'nama', 'kode_klasifikasi', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function suratKeluar(): HasMany
    {
        return $this->hasMany(OutgoingLetter::class, 'jenis', 'kode');
    }

    public function suratMasuk(): HasMany
    {
        return $this->hasMany(IncomingLetter::class, 'jenis_kode', 'kode');
    }

    /**
     * Pastikan jenis surat bawaan tersedia agar formulir selalu dapat dipakai.
     */
    public static function pastikanDefault(): void
    {
        if (static::query()->exists()) {
            return;
        }

        foreach (config('persuratan.jenis', []) as $jenis) {
            static::query()->firstOrCreate(['kode' => $jenis['kode']], [
                'nama' => $jenis['nama'],
                'kode_klasifikasi' => $jenis['kode_klasifikasi'] ?? null,
                'aktif' => true,
            ]);
        }
    }
}
