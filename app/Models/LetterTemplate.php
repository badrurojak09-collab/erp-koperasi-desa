<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterTemplate extends Model
{
    protected $fillable = ['kode', 'nama', 'jenis_kode', 'perihal', 'isi', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function jenisSurat(): BelongsTo
    {
        return $this->belongsTo(LetterType::class, 'jenis_kode', 'kode');
    }

    /**
     * Pastikan template siap pakai tersedia di Pengaturan.
     */
    public static function pastikanDefault(): void
    {
        if (static::query()->exists()) {
            return;
        }

        foreach (config('persuratan.template', []) as $template) {
            static::query()->firstOrCreate(['kode' => $template['kode']], [
                'nama' => $template['nama'],
                'jenis_kode' => $template['jenis_kode'] ?? null,
                'perihal' => $template['perihal'] ?? null,
                'isi' => $template['isi'] ?? '',
                'aktif' => true,
            ]);
        }
    }
}
