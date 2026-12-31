<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Backup database tanpa package tambahan: dump skema dan data tabel lewat PDO
 * ke file .sql di storage/app/backups. Mendukung SQLite dan MySQL.
 */
class BackupService
{
    public function direktori(): string
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        return $dir;
    }

    /**
     * @return array<int, array{nama: string, ukuran: int, waktu: int, path: string}>
     */
    public function daftar(): array
    {
        $dir = $this->direktori();
        $hasil = [];
        foreach (glob($dir.DIRECTORY_SEPARATOR.'*.sql') ?: [] as $path) {
            if (! is_file($path)) {
                continue;
            }
            $hasil[] = [
                'nama' => basename($path),
                'ukuran' => (int) filesize($path),
                'waktu' => (int) filemtime($path),
                'path' => $path,
            ];
        }

        usort($hasil, function (array $a, array $b) {
            return [$b['waktu'], strlen($b['nama']), $b['nama']] <=> [$a['waktu'], strlen($a['nama']), $a['nama']];
        });

        return $hasil;
    }

    /**
     * Buat file backup baru lalu batasi jumlah file sesuai pengaturan.
     */
    public function buat(?int $userId = null): string
    {
        $dir = $this->direktori();
        $nama = $this->namaBerikutnya($dir);
        $path = $dir.DIRECTORY_SEPARATOR.$nama;

        file_put_contents($path, $this->dump());

        $this->pangkas();

        $ukuran = (int) filesize($path);
        ActivityLogger::catat(
            'backup',
            'Membuat backup database '.$nama.' ('.$this->formatUkuran($ukuran).')',
            null,
            $userId,
            'backup',
        );

        return $nama;
    }

    /**
     * Hapus satu file backup berdasarkan nama file (tanpa path).
     */
    public function hapus(string $nama, ?int $userId = null): bool
    {
        $path = $this->path($nama);
        if (! $path) {
            return false;
        }

        $ok = @unlink($path);
        if ($ok) {
            ActivityLogger::catat('hapus_backup', 'Menghapus backup database '.basename($nama), null, $userId, 'backup');
        }

        return $ok;
    }

    public function path(string $nama): ?string
    {
        $nama = basename($nama);
        if ($nama === '' || ! str_ends_with($nama, '.sql')) {
            return null;
        }
        $path = $this->direktori().DIRECTORY_SEPARATOR.$nama;

        return is_file($path) ? $path : null;
    }

    /**
     * Sisakan sejumlah file terbaru sesuai pengaturan backup_jumlah_simpan.
     */
    public function pangkas(): void
    {
        $batas = max(1, (int) Pengaturan::angka('backup_jumlah_simpan'));
        $daftar = $this->daftar();
        foreach (array_slice($daftar, $batas) as $lebih) {
            @unlink($lebih['path']);
        }
    }

    public function formatUkuran(int $byte): string
    {
        if ($byte >= 1048576) {
            return number_format($byte / 1048576, 2, ',', '.').' MB';
        }
        if ($byte >= 1024) {
            return number_format($byte / 1024, 1, ',', '.').' KB';
        }

        return $byte.' B';
    }

    protected function namaBerikutnya(string $dir): string
    {
        $dasar = 'backup-'.now()->format('Ymd-His');
        $nama = $dasar.'.sql';
        $urutan = 2;
        while (file_exists($dir.DIRECTORY_SEPARATOR.$nama)) {
            $nama = $dasar.'-'.$urutan++.'.sql';
        }

        return $nama;
    }

    protected function dump(): string
    {
        $conn = DB::connection();
        $driver = $conn->getDriverName();
        $pdo = $conn->getPdo();

        $baris = [];
        $baris[] = '-- Backup database ERP Koperasi Desa';
        $baris[] = '-- Dibuat: '.now()->format('Y-m-d H:i:s');
        $baris[] = '-- Driver: '.$driver;
        $baris[] = '';

        if ($driver === 'sqlite') {
            $baris[] = 'PRAGMA foreign_keys=OFF;';
            $baris[] = 'BEGIN TRANSACTION;';
            $tabel = $pdo->query("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(\PDO::FETCH_ASSOC);
            foreach ($tabel as $t) {
                $nama = (string) $t['name'];
                $baris[] = '';
                $baris[] = '-- Tabel '.$nama;
                if (! empty($t['sql'])) {
                    $baris[] = rtrim((string) $t['sql'], ';').';';
                }
                foreach ($this->barisInsert($pdo, $nama, '"', '"') as $ins) {
                    $baris[] = $ins;
                }
            }
            $baris[] = '';
            $baris[] = 'COMMIT;';
            $baris[] = 'PRAGMA foreign_keys=ON;';
        } else {
            $baris[] = 'SET FOREIGN_KEY_CHECKS=0;';
            $tabel = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_NUM);
            foreach ($tabel as $t) {
                $nama = (string) $t[0];
                $baris[] = '';
                $baris[] = '-- Tabel '.$nama;
                $baris[] = 'DROP TABLE IF EXISTS `'.$nama.'`;';
                $create = $pdo->query('SHOW CREATE TABLE `'.$nama.'`')->fetch(\PDO::FETCH_NUM);
                if ($create && ! empty($create[1])) {
                    $baris[] = $create[1].';';
                }
                $quote = $driver === 'sqlite' ? '"' : '`';
                foreach ($this->barisInsert($pdo, $nama, $quote, $quote) as $ins) {
                    $baris[] = $ins;
                }
            }
            $baris[] = '';
            $baris[] = 'SET FOREIGN_KEY_CHECKS=1;';
        }

        return implode("\n", $baris)."\n";
    }

    /**
     * @return array<int, string>
     */
    protected function barisInsert(\PDO $pdo, string $tabel, string $buka, string $tutup): array
    {
        $stmt = $pdo->query('SELECT * FROM '.$buka.str_replace($tutup, $tutup.$tutup, $tabel).$tutup);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        if ($rows === []) {
            return [];
        }

        $hasil = [];
        foreach ($rows as $row) {
            $kolom = array_map(fn ($k) => $buka.$k.$tutup, array_keys($row));
            $nilai = array_map(function ($v) use ($pdo) {
                if ($v === null) {
                    return 'NULL';
                }
                if (is_int($v) || is_float($v)) {
                    return (string) $v;
                }

                return $pdo->quote((string) $v);
            }, array_values($row));
            $hasil[] = 'INSERT INTO '.$buka.$tabel.$tutup.' ('.implode(', ', $kolom).') VALUES ('.implode(', ', $nilai).');';
        }

        return $hasil;
    }
}
