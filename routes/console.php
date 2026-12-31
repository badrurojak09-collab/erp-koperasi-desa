<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Backup database otomatis; command memeriksa Pengaturan > Backup (aktif/nonaktif dan jadwal).
Schedule::command('backup:jalankan')->dailyAt('02:00');
