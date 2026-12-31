<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\LoanRestructuring;
use App\Models\Member;
use App\Models\User;
use App\Services\LoanService;
use Database\Seeders\AccountingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RestrukturisasiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @return array{bendahara: User, ketua: User, kasir: User, anggota: Member}
     */
    protected function siapkan(): array
    {
        $this->seed(AccountingSeeder::class);

        return [
            'bendahara' => $this->pengguna('bendahara'),
            'ketua' => $this->pengguna('ketua'),
            'kasir' => $this->pengguna('kasir'),
            'anggota' => $this->anggota(['nama' => 'Anggota Restrukturisasi']),
        ];
    }

    protected function buatPinjaman(array $s, bool $lunas = false): Loan
    {
        $layanan = app(LoanService::class);
        $pinjaman = $layanan->ajukan([
            'member_id' => $s['anggota']->id, 'pokok' => 1200000, 'tenor_bulan' => 12,
            'jenis_bunga' => 'flat', 'bunga_persen' => 12,
            'tanggal_pengajuan' => '2026-03-01', 'tujuan' => 'Modal usaha',
        ], $s['kasir']->id);
        $layanan->periksa($pinjaman, $s['bendahara']->id);
        $pinjaman = $layanan->setujui($pinjaman, '2026-03-10', $s['ketua']->id);

        $jadwal = $pinjaman->installments()->orderBy('ke')->get();
        $bayar = $lunas ? $jadwal : $jadwal->take(2);
        foreach ($bayar as $ins) {
            $layanan->catatPembayaran($pinjaman, [
                'jenis' => 'angsuran',
                'tanggal_bayar' => Carbon::parse($ins->tanggal_jatuh_tempo)->toDateString(),
                'jumlah' => (float) $ins->total,
            ], $s['bendahara']->id);
        }

        return $pinjaman->fresh();
    }

    public function test_pengajuan_dan_persetujuan_restrukturisasi_menyimpan_riwayat_dan_menghitung_ulang_jadwal(): void
    {
        Carbon::setTestNow('2026-06-01 09:00:00');
        $s = $this->siapkan();
        $pinjaman = $this->buatPinjaman($s);
        $this->assertSame('berjalan', $pinjaman->status);
        $jadwalAwal = $pinjaman->installments()->orderBy('ke')->get();

        // Bendahara mengajukan restrukturisasi.
        $this->actingAs($s['bendahara'])->get(route('loans.show', $pinjaman))
            ->assertOk()
            ->assertSee('Restrukturisasi Pinjaman')
            ->assertSee('Ajukan Restrukturisasi');

        $this->actingAs($s['bendahara'])->post(route('loans.restructure.store', $pinjaman), [
            'tanggal' => '2026-06-01',
            'tenor_bulan' => 15,
            'jenis_bunga' => 'efektif',
            'bunga_persen' => 10,
            'alasan' => 'Kemampuan bayar anggota menurun',
            'catatan' => 'Tenor diperpanjang dan bunga diturunkan',
        ])->assertRedirect(route('loans.show', $pinjaman))->assertSessionHas('status');

        $pengajuan = LoanRestructuring::firstOrFail();
        $this->assertSame('menunggu', $pengajuan->status);
        $this->assertSame(12, $pengajuan->tenor_lama);
        $this->assertSame(15, $pengajuan->tenor_baru);
        $this->assertSame('flat', $pengajuan->jenis_bunga_lama);
        $this->assertSame('efektif', $pengajuan->jenis_bunga_baru);
        $this->assertEquals(12, (float) $pengajuan->bunga_lama);
        $this->assertEquals(10, (float) $pengajuan->bunga_baru);
        $this->assertSame($s['bendahara']->id, $pengajuan->diajukan_oleh);
        $this->assertNotEmpty($pengajuan->snapshot_sebelum);
        $this->assertSame(12, $pengajuan->snapshot_sebelum['tenor_bulan']);
        $this->assertCount(12, $pengajuan->snapshot_sebelum['installments']);

        // Sebelum disetujui, jadwal pinjaman belum berubah.
        $this->assertSame(12, $pinjaman->fresh()->tenor_bulan);
        $this->assertSame(12, $pinjaman->installments()->count());

        // Bendahara tidak boleh menyetujui; ketua yang berwenang.
        $this->actingAs($s['bendahara'])->post(route('loans.restructure.approve', $pengajuan))->assertForbidden();

        $this->actingAs($s['ketua'])->post(route('loans.restructure.approve', $pengajuan))
            ->assertRedirect(route('loans.show', $pinjaman))
            ->assertSessionHas('status');

        $pengajuan->refresh();
        $pinjaman->refresh();
        $this->assertSame('disetujui', $pengajuan->status);
        $this->assertSame($s['ketua']->id, $pengajuan->diputuskan_oleh);
        $this->assertNotNull($pengajuan->diputuskan_at);
        $this->assertNotEmpty($pengajuan->snapshot_sesudah);
        $this->assertSame(15, $pengajuan->snapshot_sesudah['tenor_bulan']);

        $this->assertSame(15, $pinjaman->tenor_bulan);
        $this->assertSame('efektif', $pinjaman->jenis_bunga);
        $this->assertEquals(10, (float) $pinjaman->bunga_persen);

        $jadwalBaru = $pinjaman->installments()->orderBy('ke')->get();
        $this->assertSame(15, $jadwalBaru->count());
        // Dua angsuran pertama yang sudah lunas dipertahankan.
        foreach ($jadwalAwal->take(2) as $lama) {
            $baru = $jadwalBaru->firstWhere('ke', $lama->ke);
            $this->assertNotNull($baru);
            $this->assertSame('lunas', $baru->status);
            $this->assertEquals((float) $lama->pokok, (float) $baru->pokok);
            $this->assertEquals((float) $lama->total, (float) $baru->total);
        }
        // Sisa pokok dijadwalkan ulang dalam 13 angsuran baru.
        $sisaPokok = round((float) $jadwalBaru->where('ke', '>', 2)->sum('pokok'), 2);
        $this->assertEquals(1000000, $sisaPokok);
        $this->assertEquals($sisaPokok, (float) $pinjaman->sisa_pokok);
        $this->assertEquals($sisaPokok, $pengajuan->snapshot_sesudah['sisa_pokok']);

        // Tidak ada jurnal penyesuaian karena pokok tidak berubah.
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ajukan_restrukturisasi']);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'setujui_restrukturisasi']);
    }

    public function test_pengajuan_ditolak_dan_pinjaman_tidak_berubah(): void
    {
        $s = $this->siapkan();
        $pinjaman = $this->buatPinjaman($s);

        $this->actingAs($s['bendahara'])->post(route('loans.restructure.store', $pinjaman), [
            'tenor_bulan' => 18,
            'jenis_bunga' => 'flat',
            'bunga_persen' => 10,
            'alasan' => 'Penyesuaian angsuran',
        ])->assertRedirect(route('loans.show', $pinjaman));

        $pengajuan = LoanRestructuring::firstOrFail();
        $this->assertSame('menunggu', $pengajuan->status);

        // Pengajuan kedua saat masih menunggu ditolak.
        $this->actingAs($s['bendahara'])->from(route('loans.show', $pinjaman))->post(route('loans.restructure.store', $pinjaman), [
            'tenor_bulan' => 20,
            'jenis_bunga' => 'flat',
            'bunga_persen' => 10,
            'alasan' => 'Pengajuan ganda',
        ])->assertSessionHasErrors('umum');
        $this->assertSame(1, LoanRestructuring::count());

        // Ketua menolak dengan alasan.
        $this->actingAs($s['ketua'])->post(route('loans.restructure.reject', $pengajuan), [
            'alasan_penolakan' => 'Angsuran baru dinilai terlalu ringan',
        ])->assertRedirect(route('loans.show', $pinjaman));

        $pengajuan->refresh();
        $this->assertSame('ditolak', $pengajuan->status);
        $this->assertSame('Angsuran baru dinilai terlalu ringan', $pengajuan->alasan_penolakan);
        $this->assertSame($s['ketua']->id, $pengajuan->diputuskan_oleh);
        $this->assertNull($pengajuan->snapshot_sesudah);
        $this->assertSame(12, $pinjaman->fresh()->tenor_bulan);
        $this->assertSame(12, $pinjaman->installments()->count());
    }

    public function test_pinjaman_lunas_tidak_dapat_direstrukturisasi_dan_hak_akses(): void
    {
        $s = $this->siapkan();
        $pinjamanLunas = $this->buatPinjaman($s, true);
        $this->assertSame('lunas', $pinjamanLunas->status);

        $this->actingAs($s['bendahara'])->from(route('loans.show', $pinjamanLunas))->post(route('loans.restructure.store', $pinjamanLunas), [
            'tenor_bulan' => 15,
            'jenis_bunga' => 'flat',
            'bunga_persen' => 10,
            'alasan' => 'Coba restrukturisasi pinjaman lunas',
        ])->assertSessionHasErrors('umum');
        $this->assertSame(0, LoanRestructuring::count());

        // Kasir dan pengawas tidak dapat mengajukan restrukturisasi.
        $s2 = $this->siapkan();
        $pinjaman = $this->buatPinjaman($s2);
        $pengawas = $this->pengguna('pengawas');
        $data = [
            'tenor_bulan' => 18, 'jenis_bunga' => 'flat', 'bunga_persen' => 10,
            'alasan' => 'Penyesuaian angsuran',
        ];

        foreach ([$s2['kasir'], $pengawas] as $tanpaIzin) {
            $this->actingAs($tanpaIzin)->post(route('loans.restructure.store', $pinjaman), $data)->assertForbidden();
        }

        // Ketua tidak dapat mengajukan (tanpa loans.restructure), tetapi dapat menyetujui.
        $this->actingAs($s2['ketua'])->post(route('loans.restructure.store', $pinjaman), $data)->assertForbidden();
        $this->actingAs($s2['bendahara'])->post(route('loans.restructure.store', $pinjaman), $data)->assertRedirect(route('loans.show', $pinjaman));
        $pengajuan = LoanRestructuring::firstOrFail();
        $this->actingAs($s2['kasir'])->post(route('loans.restructure.approve', $pengajuan))->assertForbidden();
        $this->actingAs($pengawas)->post(route('loans.restructure.reject', $pengajuan), ['alasan_penolakan' => 'Tidak setuju'])->assertForbidden();

        // Validasi data restrukturisasi.
        $this->actingAs($s2['bendahara'])->from(route('loans.show', $pinjaman))->post(route('loans.restructure.store', $pinjaman), [
            'tenor_bulan' => 0, 'jenis_bunga' => 'salah', 'bunga_persen' => 150, 'alasan' => 'x',
        ])->assertSessionHasErrors(['tenor_bulan', 'jenis_bunga', 'bunga_persen', 'alasan']);
    }
}
