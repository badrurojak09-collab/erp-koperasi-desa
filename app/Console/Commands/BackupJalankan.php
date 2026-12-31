<?php

namespace App\Console\Commands;

use App\Support\BackupService;
use App\Support\Pengaturan;
use Illuminate\Console\Command;

class BackupJalankan extends Command
{
    protected $signature = 'backup:jalankan {--paksa : Jalankan walaupun backup nonaktif atau belum jatuh tempo}';

    protected $description = 'Menjalankan backup database otomatis sesuai pengaturan jadwal';

    public function handle(BackupService $backup): int
    {
        if (! $this->option('paksa')) {
            if ((string) Pengaturan::get('backup_aktif', '0') !== '1') {
                $this->info('Backup otomatis sedang nonaktif di Pengaturan > Backup. Dilewati.');

                return self::SUCCESS;
            }

            $jadwal = (string) Pengaturan::get('backup_jadwal', 'harian');
            $daftar = $backup->daftar();
            $terakhir = $daftar[0]['waktu'] ?? null;

            if ($terakhir !== null) {
                $batas = $jadwal === 'mingguan'
                    ? now()->subDays(7)->timestamp
                    : now()->startOfDay()->timestamp;
                if ($terakhir >= $batas) {
                    $this->info('Backup belum jatuh tempo (jadwal '.$jadwal.'). Dilewati.');

                    return self::SUCCESS;
                }
            }
        }

        $nama = $backup->buat();
        $this->info('Backup database berhasil dibuat: '.$nama);

        return self::SUCCESS;
    }
}
