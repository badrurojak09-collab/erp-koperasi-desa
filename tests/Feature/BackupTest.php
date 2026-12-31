<?php

namespace Tests\Feature;

use App\Support\Pengaturan;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        File::deleteDirectory(storage_path('app/backups'));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/backups'));
        parent::tearDown();
    }

    protected function jumlahFile(): int
    {
        return count(glob(storage_path('app/backups').'/*.sql') ?: []);
    }

    public function test_halaman_backup_hanya_super_admin_dan_tombol_backup_sekarang(): void
    {
        $admin = $this->pengguna('super_admin');

        $this->actingAs($admin)->get('/pengaturan/backup')
            ->assertOk()
            ->assertSee('Backup Database')
            ->assertSee('Backup Sekarang')
            ->assertSee('Catatan Cron cPanel');

        foreach (['bendahara', 'ketua', 'kasir', 'pengurus', 'pengawas'] as $role) {
            $user = $this->pengguna($role);
            $this->actingAs($user)->get('/pengaturan/backup')->assertForbidden();
            $this->actingAs($user)->post('/pengaturan/backup')->assertForbidden();
        }
    }

    public function test_backup_sekarang_unduh_dan_hapus(): void
    {
        $admin = $this->pengguna('super_admin');

        $this->actingAs($admin)->post('/pengaturan/backup')
            ->assertRedirect(route('settings.backup.index'))
            ->assertSessionHas('status');

        $this->assertSame(1, $this->jumlahFile());
        $nama = basename((glob(storage_path('app/backups').'/*.sql') ?: [])[0]);
        $path = storage_path('app/backups/'.$nama);
        $isi = file_get_contents($path);
        $this->assertStringContainsString('-- Backup database ERP Koperasi Desa', $isi);
        $this->assertStringContainsString('CREATE TABLE', $isi);
        $this->assertStringContainsString('INSERT INTO "users"', $isi);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'backup', 'modul' => 'backup', 'user_id' => $admin->id]);

        $this->actingAs($admin)->get('/pengaturan/backup')->assertOk()->assertSee($nama);

        // Unduh berkas .sql.
        $unduh = $this->actingAs($admin)->get('/pengaturan/backup/'.$nama.'/unduh');
        $unduh->assertOk()->assertDownload($nama);
        $this->assertStringContainsString('CREATE TABLE', file_get_contents($unduh->baseResponse->getFile()->getPathname()));

        // Hapus berkas.
        $this->actingAs($admin)->delete('/pengaturan/backup/'.$nama)
            ->assertRedirect(route('settings.backup.index'))
            ->assertSessionHas('status');
        $this->assertFileDoesNotExist($path);
        $this->assertSame(0, $this->jumlahFile());
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'hapus_backup', 'modul' => 'backup']);

        $this->actingAs($admin)->get('/pengaturan/backup/'.$nama.'/unduh')->assertNotFound();
    }

    public function test_pengaturan_backup_dan_batas_jumlah_file(): void
    {
        $admin = $this->pengguna('super_admin');

        $this->actingAs($admin)->put('/pengaturan/backup', [
            'backup_aktif' => '1',
            'backup_jadwal' => 'mingguan',
            'backup_jumlah_simpan' => 2,
        ])->assertRedirect(route('settings.backup.index'))->assertSessionHas('status');

        $this->assertSame('1', (string) Pengaturan::get('backup_aktif'));
        $this->assertSame('mingguan', Pengaturan::get('backup_jadwal'));
        $this->assertSame('2', (string) Pengaturan::get('backup_jumlah_simpan'));
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ubah_pengaturan_backup', 'modul' => 'pengaturan']);

        $this->actingAs($admin)->post('/pengaturan/backup')->assertRedirect();
        $this->actingAs($admin)->post('/pengaturan/backup')->assertRedirect();
        $this->actingAs($admin)->post('/pengaturan/backup')->assertRedirect();
        $this->assertSame(2, $this->jumlahFile(), 'Jumlah file backup harus dibatasi sesuai pengaturan.');

        // Validasi pengaturan.
        $this->actingAs($admin)->from('/pengaturan/backup')->put('/pengaturan/backup', [
            'backup_jadwal' => 'tiap_detik',
            'backup_jumlah_simpan' => 99,
        ])->assertSessionHasErrors(['backup_jadwal', 'backup_jumlah_simpan']);

        // Backup manual tetap jalan walau otomatis nonaktif.
        $this->actingAs($admin)->put('/pengaturan/backup', [
            'backup_jadwal' => 'harian',
            'backup_jumlah_simpan' => 1,
        ])->assertRedirect();
        $this->assertSame('0', (string) Pengaturan::get('backup_aktif'));
        $this->assertSame(1, $this->jumlahFile(), 'Mengurangi batas jumlah file langsung memangkas file lama.');
    }

    public function test_command_backup_otomatis_dan_jadwal(): void
    {
        // Event scheduler terdaftar.
        $event = collect(app(Schedule::class)->events())->first(
            fn ($e) => str_contains((string) $e->command, 'backup:jalankan')
        );
        $this->assertNotNull($event, 'Command backup:jalankan harus terdaftar di scheduler.');

        // Nonaktif: command melewati backup.
        Pengaturan::setBanyak(['backup_aktif' => '0', 'backup_jadwal' => 'harian', 'backup_jumlah_simpan' => '5']);
        $this->artisan('backup:jalankan')->assertExitCode(0);
        $this->assertSame(0, $this->jumlahFile());

        // Aktif harian: sekali jalan membuat file, jalan kedua di hari yang sama dilewati.
        Pengaturan::set('backup_aktif', '1');
        $this->artisan('backup:jalankan')->assertExitCode(0);
        $this->assertSame(1, $this->jumlahFile());
        $this->artisan('backup:jalankan')->assertExitCode(0);
        $this->assertSame(1, $this->jumlahFile());

        // --paksa tetap membuat backup baru.
        $this->artisan('backup:jalankan', ['--paksa' => true])->assertExitCode(0);
        $this->assertSame(2, $this->jumlahFile());

        // Jadwal mingguan: semua backup yang dibuat 8 hari lalu sudah jatuh tempo.
        Pengaturan::set('backup_jadwal', 'mingguan');
        foreach (glob(storage_path('app/backups').'/*.sql') ?: [] as $berkas) {
            touch($berkas, now()->subDays(8)->timestamp);
        }
        $this->artisan('backup:jalankan')->assertExitCode(0);
        $this->assertSame(3, $this->jumlahFile());
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'backup', 'modul' => 'backup']);
    }
}
