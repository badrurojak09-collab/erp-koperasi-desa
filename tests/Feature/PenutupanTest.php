<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\MemberClosure;
use App\Models\SavingsTransaction;
use App\Services\LoanService;
use App\Services\SavingsService;
use Database\Seeders\AccountingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PenutupanTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_wizard_menghitung_semua_simpanan_menutup_dengan_potongan_dan_jurnal_seimbang(): void
    {
        Carbon::setTestNow('2026-05-20 09:00:00');
        $this->seed(AccountingSeeder::class);
        $bendahara = $this->pengguna('bendahara');
        $kasir = $this->pengguna('kasir');
        $anggota = $this->anggota(['nama' => 'Slamet Keluar', 'no_hp' => '081211112222']);

        $simpanan = app(SavingsService::class);
        $simpanan->catat(['member_id' => $anggota->id, 'jenis' => 'pokok', 'jumlah' => 100000, 'tanggal' => '2026-01-10'], $kasir->id);
        $simpanan->catat(['member_id' => $anggota->id, 'jenis' => 'wajib', 'jumlah' => 40000, 'tanggal' => '2026-02-10'], $kasir->id);
        $simpanan->catat(['member_id' => $anggota->id, 'jenis' => 'sukarela', 'jumlah' => 60000, 'tanggal' => '2026-03-10'], $kasir->id);

        $this->actingAs($bendahara)->get(route('members.closure', $anggota))
            ->assertOk()
            ->assertSee('Rincian Simpanan')
            ->assertSee('200.000')
            ->assertSee('Proses Penutupan Keanggotaan');

        $this->actingAs($bendahara)->post(route('members.closure.store', $anggota), [
            'tanggal' => '2026-05-20',
            'potongan' => 10000,
            'potongan_keterangan' => 'Tunggakan iuran',
            'metode' => 'tunai',
            'alasan' => 'Pindah domisili keluar desa',
        ])->assertRedirect(route('members.show', $anggota))->assertSessionHas('status');

        $anggota->refresh();
        $this->assertSame('keluar', $anggota->status);
        $this->assertSame('2026-05-20', $anggota->tanggal_keluar->toDateString());
        $this->assertSame('Pindah domisili keluar desa', $anggota->alasan_keluar);

        $closure = MemberClosure::firstOrFail();
        $this->assertSame('TUT-2026-0001', $closure->nomor_penutupan);
        $this->assertEquals(200000, (float) $closure->total_simpanan);
        $this->assertEquals(10000, (float) $closure->total_potongan);
        $this->assertEquals(190000, (float) $closure->total_dikembalikan);

        $penutupan = SavingsTransaction::where('jenis', 'penutupan')->firstOrFail();
        $this->assertEquals(200000, (float) $penutupan->jumlah);
        $this->assertEquals(['pokok' => 100000, 'wajib' => 40000, 'sukarela' => 60000], collect($penutupan->rincian)->only(['pokok', 'wajib', 'sukarela'])->all());
        $this->assertEquals(200000, (float) $penutupan->rincian['total']);
        $this->assertEquals(190000, (float) $penutupan->rincian['dikembalikan']);
        $this->assertNotNull($closure->savings_transaction_id);

        $jurnal = Journal::where('sumber', 'penutupan_simpanan')->firstOrFail();
        $jurnal->load('lines');
        $this->assertEquals(200000, $jurnal->totalDebit());
        $this->assertEquals(200000, $jurnal->totalKredit());
        $this->assertEquals($jurnal->totalDebit(), $jurnal->totalKredit());

        // Saldo berjalan mulai 0 karena transaksi penutupan mengimbangi seluruh saldo lama.
        $saldo = app(SavingsService::class)->saldoMember($anggota);
        $this->assertEquals(0, (float) $saldo['total']);

        // Anggota keluar tidak bisa membuat transaksi simpanan baru.
        $this->actingAs($kasir)->from('/simpanan/baru')->post('/simpanan', [
            'member_id' => $anggota->id,
            'jenis' => 'sukarela',
            'jumlah' => 50000,
            'tanggal' => '2026-05-21',
        ])->assertSessionHasErrors();
        $this->assertSame(1, SavingsTransaction::where('jenis', 'penutupan')->count());
        $this->assertSame(0, SavingsTransaction::where('member_id', $anggota->id)->where('tanggal', '2026-05-21')->count());

        // Surat konfirmasi berkop dapat dicetak.
        $this->actingAs($bendahara)->get(route('members.closure.print', [$anggota, $closure]))
            ->assertOk()
            ->assertSee('SURAT KONFIRMASI PENUTUPAN SIMPANAN')
            ->assertSee('TUT-2026-0001')
            ->assertSee('Slamet Keluar');

        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tutup_keanggotaan', 'user_id' => $bendahara->id]);
    }

    public function test_penutupan_ditolak_bila_ada_pinjaman_belum_lunas_atau_belum_diputuskan(): void
    {
        $this->seed(AccountingSeeder::class);
        $bendahara = $this->pengguna('bendahara');
        $kasir = $this->pengguna('kasir');
        $ketua = $this->pengguna('ketua');
        $anggota = $this->anggota();

        $layanan = app(LoanService::class);
        $pinjaman = $layanan->ajukan([
            'member_id' => $anggota->id, 'pokok' => 1200000, 'tenor_bulan' => 12,
            'jenis_bunga' => 'flat', 'bunga_persen' => 12,
            'tanggal_pengajuan' => '2026-03-01', 'tujuan' => 'Modal usaha',
        ], $kasir->id);
        $layanan->periksa($pinjaman, $bendahara->id);
        $layanan->setujui($pinjaman, '2026-03-10', $ketua->id);

        $this->actingAs($bendahara)->get(route('members.closure', $anggota))
            ->assertOk()
            ->assertSee('belum lunas');

        $this->actingAs($bendahara)->from(route('members.closure', $anggota))->post(route('members.closure.store', $anggota), [
            'tanggal' => '2026-05-20',
            'metode' => 'tunai',
            'alasan' => 'Pindah domisili keluar desa',
        ])->assertSessionHasErrors('umum');

        $this->assertSame('aktif', $anggota->fresh()->status);
        $this->assertSame(0, MemberClosure::count());

        // Pinjaman ditolak tidak menghalangi penutupan.
        $anggota2 = $this->anggota();
        $ditolak = $layanan->ajukan([
            'member_id' => $anggota2->id, 'pokok' => 1000000, 'tenor_bulan' => 12,
            'jenis_bunga' => 'flat', 'bunga_persen' => 12,
            'tanggal_pengajuan' => '2026-03-01', 'tujuan' => 'Modal usaha',
        ], $kasir->id);
        $layanan->periksa($ditolak, $bendahara->id);
        $layanan->tolak($ditolak, 'Kemampuan bayar belum memadai.', $ketua->id);

        $this->actingAs($bendahara)->post(route('members.closure.store', $anggota2), [
            'tanggal' => '2026-05-20',
            'metode' => 'tunai',
            'alasan' => 'Pindah domisili keluar desa',
        ])->assertRedirect(route('members.show', $anggota2));
        $this->assertSame('keluar', $anggota2->fresh()->status);
    }

    public function test_potongan_melebihi_total_simpanan_ditolak(): void
    {
        $this->seed(AccountingSeeder::class);
        $bendahara = $this->pengguna('bendahara');
        $anggota = $this->anggota();

        $this->actingAs($bendahara)->from(route('members.closure', $anggota))->post(route('members.closure.store', $anggota), [
            'tanggal' => '2026-05-20',
            'potongan' => 50000,
            'metode' => 'tunai',
            'alasan' => 'Pindah domisili keluar desa',
        ])->assertSessionHasErrors('potongan');

        $this->assertSame('aktif', $anggota->fresh()->status);
        $this->assertSame(0, MemberClosure::count());
    }

    public function test_aktivasi_kembali_memeriksa_izin_saldo_mulai_nol_dan_pokok_bisa_disetor_lagi(): void
    {
        $this->seed(AccountingSeeder::class);
        $bendahara = $this->pengguna('bendahara');
        $kasir = $this->pengguna('kasir');
        $pengurus = $this->pengguna('pengurus');
        $pengawas = $this->pengguna('pengawas');
        $anggota = $this->anggota();

        app(SavingsService::class)->catat(['member_id' => $anggota->id, 'jenis' => 'pokok', 'jumlah' => 100000, 'tanggal' => '2026-01-10'], $kasir->id);
        app(SavingsService::class)->catat(['member_id' => $anggota->id, 'jenis' => 'sukarela', 'jumlah' => 50000, 'tanggal' => '2026-02-10'], $kasir->id);

        // Peran tanpa izin savings.close tidak boleh membuka wizard atau memproses penutupan.
        foreach ([$kasir, $pengurus, $pengawas] as $tanpaIzin) {
            $this->actingAs($tanpaIzin)->get(route('members.closure', $anggota))->assertForbidden();
            $this->actingAs($tanpaIzin)->post(route('members.closure.store', $anggota), [
                'tanggal' => '2026-05-20', 'metode' => 'tunai', 'alasan' => 'Pindah domisili keluar desa',
            ])->assertForbidden();
        }

        $this->actingAs($bendahara)->post(route('members.closure.store', $anggota), [
            'tanggal' => '2026-05-20', 'metode' => 'tunai', 'alasan' => 'Pindah domisili keluar desa',
        ])->assertRedirect(route('members.show', $anggota));

        // Anggota keluar tidak boleh diaktifkan kembali oleh peran tanpa izin.
        $this->actingAs($kasir)->post(route('members.reactivate', $anggota), ['alasan' => 'Kembali bergabung'])->assertForbidden();

        $this->actingAs($bendahara)->get(route('members.show', $anggota))
            ->assertOk()
            ->assertSee('Keanggotaan Keluar')
            ->assertSee('Aktivasi Kembali Anggota');

        $this->actingAs($bendahara)->post(route('members.reactivate', $anggota), [
            'alasan' => 'Anggota kembali berdomisili di desa',
        ])->assertRedirect(route('members.show', $anggota));

        $anggota->refresh();
        $this->assertSame('aktif', $anggota->status);
        $this->assertNull($anggota->tanggal_keluar);
        $this->assertNull($anggota->alasan_keluar);
        $closure = MemberClosure::firstOrFail();
        $this->assertNotNull($closure->dibuka_kembali_at);
        $this->assertSame('Anggota kembali berdomisili di desa', $closure->alasan_aktivasi);

        $saldo = app(SavingsService::class)->saldoMember($anggota);
        $this->assertEquals(0, (float) $saldo['total']);

        // Setelah aktivasi kembali, simpanan pokok boleh disetor lagi.
        $this->actingAs($kasir)->post('/simpanan', [
            'member_id' => $anggota->id, 'jenis' => 'pokok', 'jumlah' => 100000, 'tanggal' => '2026-06-01',
        ])->assertRedirect(route('savings.member', $anggota));
        $this->assertEquals(100000, (float) app(SavingsService::class)->saldoMember($anggota->fresh())['pokok']);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'aktifkan_kembali', 'user_id' => $bendahara->id]);
    }
}
