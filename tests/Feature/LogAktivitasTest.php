<?php

namespace Tests\Feature;

use App\Support\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogAktivitasTest extends TestCase
{
    use RefreshDatabase;

    public function test_log_aktivitas_hanya_super_admin_dan_sidebar_tersedia(): void
    {
        $admin = $this->pengguna('super_admin');
        $kasir = $this->pengguna('kasir');

        ActivityLogger::catat('tambah_anggota', 'Menambah anggota Uji Coba', null, $kasir->id);

        $this->actingAs($admin)->get('/dasbor')->assertOk()->assertSee('Log Aktivitas');
        $this->actingAs($admin)->get('/log-aktivitas')
            ->assertOk()
            ->assertSee('Log Aktivitas')
            ->assertSee('Menambah anggota Uji Coba')
            ->assertSee($kasir->name)
            ->assertSee('Keanggotaan');

        foreach (['ketua', 'bendahara', 'kasir', 'pengurus', 'pengawas'] as $role) {
            $user = $this->pengguna($role);
            $this->actingAs($user)->get('/log-aktivitas')->assertForbidden();
            $this->actingAs($user)->get('/log-aktivitas/ekspor')->assertForbidden();
        }
    }

    public function test_modul_otomatis_dan_filter_tanggal_pengguna_modul_pencarian(): void
    {
        $admin = $this->pengguna('super_admin');
        $kasir = $this->pengguna('kasir');
        $bendahara = $this->pengguna('bendahara');

        $logLama = ActivityLogger::catat('penjualan_unit_usaha', 'Penjualan JUAL-2026-000001 sebesar Rp 70.000', null, $kasir->id);
        $logLama->forceFill(['created_at' => '2026-05-01 10:00:00', 'updated_at' => '2026-05-01 10:00:00'])->save();

        $logBaru = ActivityLogger::catat('backup', 'Membuat backup database backup-20260602.sql', null, $bendahara->id);
        $logBaru->forceFill(['created_at' => '2026-06-02 02:00:00', 'updated_at' => '2026-06-02 02:00:00'])->save();

        $this->assertDatabaseHas('activity_logs', ['id' => $logLama->id, 'modul' => 'unit_usaha']);
        $this->assertDatabaseHas('activity_logs', ['id' => $logBaru->id, 'modul' => 'backup']);

        // Filter pengguna.
        $this->actingAs($admin)->get('/log-aktivitas?pengguna='.$kasir->id)->assertOk()
            ->assertSee('JUAL-2026-000001')
            ->assertDontSee('backup-20260602.sql');

        // Filter modul.
        $this->actingAs($admin)->get('/log-aktivitas?modul=backup')->assertOk()
            ->assertSee('backup-20260602.sql')
            ->assertDontSee('JUAL-2026-000001');

        // Filter tanggal.
        $this->actingAs($admin)->get('/log-aktivitas?dari=2026-06-01&sampai=2026-06-30')->assertOk()
            ->assertSee('backup-20260602.sql')
            ->assertDontSee('JUAL-2026-000001');

        // Pencarian ringkasan / nama pengguna.
        $this->actingAs($admin)->get('/log-aktivitas?q=JUAL-2026')->assertOk()
            ->assertSee('JUAL-2026-000001')
            ->assertDontSee('backup-20260602.sql');
        $this->actingAs($admin)->get('/log-aktivitas?q='.urlencode($bendahara->name))->assertOk()
            ->assertDontSee('JUAL-2026-000001');
    }

    public function test_aksi_penting_tercatat_dengan_modul_dan_ekspor_csv(): void
    {
        $admin = $this->pengguna('super_admin');
        $kasir = $this->pengguna('kasir');

        // Aksi login tercatat dengan modul auth.
        $this->post('/login', ['login' => $kasir->username, 'password' => 'Koperasi123!'])
            ->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'login', 'modul' => 'auth', 'user_id' => $kasir->id]);
        auth()->logout();

        // Ubah pengaturan tercatat dengan modul pengaturan.
        $this->actingAs($admin)->put('/pengaturan', $this->dataPengaturanValid(['ketua_nama' => 'Ketua Uji Log']))
            ->assertRedirect(route('settings.index'));
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ubah_pengaturan', 'modul' => 'pengaturan']);

        ActivityLogger::catat('void_penjualan', 'Membatalkan penjualan JUAL-2026-000002', null, $admin->id);

        // Ekspor CSV sesuai filter.
        $respon = $this->actingAs($admin)->get('/log-aktivitas/ekspor?modul=unit_usaha');
        $respon->assertOk();
        $this->assertStringContainsString('text/csv', (string) $respon->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', (string) $respon->headers->get('Content-Disposition'));
        $isi = $respon->streamedContent();
        $this->assertStringContainsString('Waktu,Pengguna,Peran,Aksi,Modul,Ringkasan', $isi);
        $this->assertStringContainsString('void_penjualan', $isi);
        $this->assertStringContainsString('Unit Usaha', $isi);
        $this->assertStringNotContainsString('ubah_pengaturan', $isi);

        // Aksi ekspor itu sendiri tercatat.
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ekspor_log', 'modul' => 'log', 'user_id' => $admin->id]);

        // Filter modul pada halaman tetap bisa menampilkan log baru.
        $this->actingAs($admin)->get('/log-aktivitas?modul=log')->assertOk()->assertSee('Mengekspor log aktivitas');
    }
}
