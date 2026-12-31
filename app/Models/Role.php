<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = [
        'nama',
        'slug',
        'keterangan',
        'is_builtin',
    ];

    protected function casts(): array
    {
        return [
            'is_builtin' => 'boolean',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'role_user');
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(RolePermission::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->slug === 'super_admin';
    }

    /**
     * Daftar izin efektif peran. Super admin selalu memiliki semua izin.
     *
     * @return array<int, string>
     */
    public function izinList(): array
    {
        if ($this->isSuperAdmin()) {
            return ['*'];
        }

        return $this->permissions()->pluck('izin')->unique()->values()->all();
    }

    public function getIzinAttribute(): array
    {
        return $this->izinList();
    }

    public function getKemampuanAttribute(): array
    {
        return $this->izinList();
    }

    public function hasPermission(string $izin): bool
    {
        $dimiliki = $this->izinList();

        return in_array('*', $dimiliki, true) || in_array($izin, $dimiliki, true);
    }

    /**
     * Simpan izin peran, hanya izin yang terdaftar di config/akses.php.
     *
     * @param  array<int, string>  $izin
     */
    public function sinkronIzin(array $izin): void
    {
        if ($this->isSuperAdmin()) {
            return;
        }

        $valid = array_keys(config('akses.izin', []));
        $bersih = array_values(array_unique(array_intersect($izin, $valid)));

        $this->permissions()->delete();

        foreach ($bersih as $satu) {
            RolePermission::create(['role_id' => $this->id, 'izin' => $satu]);
        }
    }

    /**
     * Pastikan peran bawaan dari config/akses.php tersedia di database.
     */
    public static function pastikanBawaan(): void
    {
        foreach (config('akses.roles', []) as $slug => $info) {
            $role = static::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'nama' => $info['label'] ?? ucfirst((string) $slug),
                    'keterangan' => $info['deskripsi'] ?? null,
                    'is_builtin' => true,
                ],
            );

            if ($slug === 'super_admin' || ! $role->wasRecentlyCreated) {
                continue;
            }

            $izin = array_values(array_filter((array) ($info['izin'] ?? []), fn ($i) => $i !== '*'));
            $role->sinkronIzin($izin);
        }
    }
}
