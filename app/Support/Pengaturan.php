<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Akses terpusat ke pengaturan koperasi (tabel settings + default config).
 */
class Pengaturan
{
    public const CACHE_KEY = 'koperasi.pengaturan';

    /** @var array<string, string>|null */
    protected static ?array $memori = null;

    /**
     * @return array<string, string>
     */
    public static function semua(): array
    {
        if (static::$memori !== null) {
            return static::$memori;
        }

        $default = config('koperasi.default', []);

        try {
            $tersimpan = Cache::rememberForever(self::CACHE_KEY, function () {
                return Setting::query()->pluck('value', 'key')->all();
            });
        } catch (Throwable) {
            $tersimpan = [];
        }

        return static::$memori = array_merge($default, array_filter(
            $tersimpan,
            fn ($v) => $v !== null,
        ));
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $semua = static::semua();

        return $semua[$key] ?? ($default ?? config('koperasi.default.'.$key));
    }

    public static function angka(string $key): float
    {
        return (float) static::get($key, 0);
    }

    public static function set(string $key, ?string $value): void
    {
        Setting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => self::grupUntuk($key)],
        );

        static::lupakan();
    }

    /**
     * @param  array<string, string|null>  $nilai
     */
    public static function setBanyak(array $nilai): void
    {
        foreach ($nilai as $key => $value) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => self::grupUntuk($key)],
            );
        }

        static::lupakan();
    }

    public static function lupakan(): void
    {
        static::$memori = null;

        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // Abaikan bila cache belum siap (misal saat migrasi).
        }
    }

    /**
     * Data tema & aksen siap pakai untuk CSS variabel.
     *
     * @return array<string, string>
     */
    public static function variabelTampilan(): array
    {
        $temaKey = (string) static::get('tema', 'krem');
        $aksenKey = (string) static::get('warna_aksen', 'hutan');

        $tema = config('koperasi.tema.'.$temaKey.'.warna') ?? config('koperasi.tema.krem.warna');
        $aksen = config('koperasi.aksen.'.$aksenKey) ?? config('koperasi.aksen.hutan');

        return array_merge($tema, [
            '--accent' => $aksen['primary'],
            '--accent-dark' => $aksen['dark'],
            '--accent-soft' => $aksen['soft'],
            '--accent-ring' => $aksen['ring'],
            '--sidebar-bg' => $aksen['sidebar'],
            '--sidebar-bg-2' => $aksen['sidebar-2'],
        ]);
    }

    public static function grupUntuk(string $key): string
    {
        foreach (config('koperasi.grup', []) as $grup => $definisi) {
            if (in_array($key, $definisi['kolom'] ?? [], true)) {
                return $grup;
            }
        }

        return 'umum';
    }
}
