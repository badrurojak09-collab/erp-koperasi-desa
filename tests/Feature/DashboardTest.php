<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\SavingsTransaction;
use App\Support\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dasbor_menampilkan_ringkasan_koperasi(): void
    {
        $admin = $this->pengguna('super_admin');
        $a1 = $this->anggota(['nama' => 'Anggota Satu', 'status' => 'aktif']);
        $a2 = $this->anggota(['nama' => 'Anggota Dua', 'status' => 'aktif']);

        SavingsTransaction::create(['member_id' => $a1->id, 'jenis' => 'pokok', 'jumlah' => 100000, 'tanggal' => now()->toDateString()]);
        SavingsTransaction::create(['member_id' => $a1->id, 'jenis' => 'wajib', 'jumlah' => 50000, 'tanggal' => now()->toDateString()]);
        SavingsTransaction::create(['member_id' => $a2->id, 'jenis' => 'penarikan', 'jumlah' => 20000, 'tanggal' => now()->toDateString()]);

        Loan::create([
            'member_id' => $a1->id,
            'nomor_pinjaman' => 'PIN-2026-0001',
            'pokok' => 2000000,
            'bunga_persen' => 12,
            'tenor_bulan' => 12,
            'sisa_pokok' => 1500000,
            'status' => 'berjalan',
            'tanggal_akad' => now()->toDateString(),
        ]);
        Loan::create([
            'member_id' => $a2->id,
            'nomor_pinjaman' => 'PIN-2026-0002',
            'pokok' => 1000000,
            'bunga_persen' => 12,
            'tenor_bulan' => 6,
            'sisa_pokok' => 0,
            'status' => 'lunas',
            'tanggal_akad' => now()->subMonths(2)->toDateString(),
        ]);

        ActivityLogger::catat('tambah_anggota', 'Menguji aktivitas dasbor', $a1, $admin->id);

        $this->actingAs($admin)
            ->get('/dasbor')
            ->assertOk()
            ->assertSee('Jumlah Anggota')
            ->assertSee('Total Simpanan')
            ->assertSee('Pinjaman Berjalan')
            ->assertSee('Arus Simpanan', false)
            ->assertSee('Aktivitas Terbaru')
            ->assertSee('Menguji aktivitas dasbor')
            ->assertSee('Anggota Satu')
            ->assertViewHas('totalAnggota', 2)
            ->assertViewHas('anggotaAktif', 2)
            ->assertViewHas('pinjamanBerjalan', 1)
            ->assertViewHas('grafik', fn ($grafik) => count($grafik) === 6);

        $respon = $this->actingAs($admin)->get('/dasbor');
        $this->assertEqualsWithDelta(130000, $respon->viewData('totalSimpanan'), 0.01);
        $this->assertEqualsWithDelta(1500000, $respon->viewData('sisaPinjaman'), 0.01);
        $this->assertEqualsWithDelta(3000000, $respon->viewData('totalPinjaman'), 0.01);
    }

    public function test_dasbor_tetap_tampil_saat_data_kosong(): void
    {
        $pengawas = $this->pengguna('pengawas');

        $this->actingAs($pengawas)
            ->get('/dasbor')
            ->assertOk()
            ->assertSee('Belum ada anggota')
            ->assertViewHas('totalAnggota', 0);
    }
}
