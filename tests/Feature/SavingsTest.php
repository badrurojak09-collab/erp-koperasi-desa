<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\SavingsCorrection;
use App\Models\SavingsTransaction;
use App\Services\SavingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SavingsTest extends TestCase
{
    use RefreshDatabase;

    protected function simpanan(): SavingsService
    {
        return app(SavingsService::class);
    }

    protected function catat(Member $member, string $jenis, float $jumlah, string $tanggal = '2026-03-10', ?int $userId = null): SavingsTransaction
    {
        return $this->simpanan()->catat([
            'member_id' => $member->id,
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'tanggal' => $tanggal,
            'keterangan' => 'Uji '.$jenis,
        ], $userId);
    }

    public function test_kasir_mencatat_setoran_sukarela_dengan_nomor_transaksi_otomatis(): void
    {
        $kasir = $this->pengguna('kasir');
        $anggota = $this->anggota();

        $this->actingAs($kasir)
            ->post('/simpanan', [
                'member_id' => $anggota->id,
                'jenis' => 'sukarela',
                'jumlah' => 150000,
                'tanggal' => '2026-04-05',
                'keterangan' => 'Setoran tunai',
            ])
            ->assertRedirect(route('savings.member', $anggota))
            ->assertSessionHas('status');

        $transaksi = SavingsTransaction::firstOrFail();
        $this->assertSame('SIM-2026-000001', $transaksi->nomor_transaksi);
        $this->assertSame('sah', $transaksi->status);
        $this->assertSame('sukarela', $transaksi->jenis);
        $this->assertSame(150000.0, (float) $transaksi->jumlah);
        $this->assertSame($kasir->id, $transaksi->created_by);
        $this->assertSame('2026-04-05', $transaksi->tanggal->toDateString());
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'catat_simpanan', 'user_id' => $kasir->id]);

        $this->assertSame(150000.0, $this->simpanan()->saldoMember($anggota)['sukarela']);
    }

    public function test_pengurus_bisa_mencatat_dan_melihat_simpanan(): void
    {
        $pengurus = $this->pengguna('pengurus');
        $anggota = $this->anggota();

        $this->actingAs($pengurus)->get('/simpanan')->assertOk();
        $this->actingAs($pengurus)->get('/simpanan/baru')->assertOk();
        $this->actingAs($pengurus)
            ->post('/simpanan', [
                'member_id' => $anggota->id,
                'jenis' => 'wajib',
                'jumlah' => 20000,
                'tanggal' => '2026-05-10',
            ])
            ->assertRedirect(route('savings.member', $anggota));

        $this->assertDatabaseHas('savings_transactions', [
            'member_id' => $anggota->id,
            'jenis' => 'wajib',
            'nomor_transaksi' => 'SIM-2026-000001',
            'created_by' => $pengurus->id,
        ]);
    }

    public function test_nomor_transaksi_berurutan_dan_mulai_lagi_setiap_tahun(): void
    {
        $kasir = $this->pengguna('kasir');
        $anggota = $this->anggota();

        $a = $this->catat($anggota, 'wajib', 20000, '2026-01-10', $kasir->id);
        $b = $this->catat($anggota, 'wajib', 20000, '2026-12-10', $kasir->id);
        $c = $this->catat($anggota, 'wajib', 25000, '2027-01-10', $kasir->id);

        $this->assertSame('SIM-2026-000001', $a->nomor_transaksi);
        $this->assertSame('SIM-2026-000002', $b->nomor_transaksi);
        $this->assertSame('SIM-2027-000001', $c->nomor_transaksi);
    }

    public function test_simpanan_pokok_hanya_bisa_dicatat_sekali(): void
    {
        $kasir = $this->pengguna('kasir');
        $anggota = $this->anggota();

        $this->actingAs($kasir)
            ->post('/simpanan', [
                'member_id' => $anggota->id,
                'jenis' => 'pokok',
                'jumlah' => 100000,
                'tanggal' => '2026-01-15',
            ])
            ->assertRedirect(route('savings.member', $anggota));

        $this->actingAs($kasir)
            ->from('/simpanan/baru')
            ->post('/simpanan', [
                'member_id' => $anggota->id,
                'jenis' => 'pokok',
                'jumlah' => 100000,
                'tanggal' => '2026-02-15',
            ])
            ->assertRedirect('/simpanan/baru')
            ->assertSessionHasErrors('jenis');

        $this->assertSame(1, SavingsTransaction::where('member_id', $anggota->id)->where('jenis', 'pokok')->count());
        $this->assertSame(100000.0, $this->simpanan()->saldoMember($anggota)['pokok']);
    }

    public function test_penarikan_melebihi_saldo_sukarela_ditolak(): void
    {
        $kasir = $this->pengguna('kasir');
        $anggota = $this->anggota();
        $this->catat($anggota, 'sukarela', 100000, '2026-03-01', $kasir->id);

        $this->actingAs($kasir)
            ->from('/simpanan/baru')
            ->post('/simpanan', [
                'member_id' => $anggota->id,
                'jenis' => 'penarikan',
                'jumlah' => 150000,
                'tanggal' => '2026-03-02',
            ])
            ->assertRedirect('/simpanan/baru')
            ->assertSessionHasErrors('jumlah');

        $this->assertSame(1, SavingsTransaction::count());
        $this->assertSame(100000.0, $this->simpanan()->saldoMember($anggota)['sukarela']);

        // Penarikan sesuai saldo diterima dan saldo berkurang.
        $this->actingAs($kasir)
            ->post('/simpanan', [
                'member_id' => $anggota->id,
                'jenis' => 'penarikan',
                'jumlah' => 60000,
                'tanggal' => '2026-03-03',
            ])
            ->assertRedirect(route('savings.member', $anggota));

        $this->assertSame(40000.0, $this->simpanan()->saldoMember($anggota)['sukarela']);
        $this->assertDatabaseHas('savings_transactions', [
            'member_id' => $anggota->id,
            'jenis' => 'penarikan',
            'jumlah' => '60000.00',
            'nomor_transaksi' => 'SIM-2026-000002',
        ]);
    }

    public function test_penarikan_tidak_boleh_memakai_simpanan_pokok_dan_wajib(): void
    {
        $kasir = $this->pengguna('kasir');
        $anggota = $this->anggota();
        $this->catat($anggota, 'pokok', 100000, '2026-01-10', $kasir->id);
        $this->catat($anggota, 'wajib', 60000, '2026-01-10', $kasir->id);

        $saldo = $this->simpanan()->saldoMember($anggota);
        $this->assertSame(100000.0, $saldo['pokok']);
        $this->assertSame(60000.0, $saldo['wajib']);
        $this->assertSame(0.0, $saldo['sukarela']);
        $this->assertSame(160000.0, $saldo['total']);

        $this->expectException(ValidationException::class);
        $this->catat($anggota, 'penarikan', 10000, '2026-02-01', $kasir->id);
    }

    public function test_saldo_per_jenis_dan_buku_simpanan_anggota_dengan_filter(): void
    {
        $kasir = $this->pengguna('kasir');
        $pengawas = $this->pengguna('pengawas');
        $anggota = $this->anggota();

        $this->catat($anggota, 'pokok', 100000, '2026-01-10', $kasir->id);
        $this->catat($anggota, 'wajib', 20000, '2026-02-10', $kasir->id);
        $sukarela1 = $this->catat($anggota, 'sukarela', 150000, '2026-03-05', $kasir->id);
        $this->catat($anggota, 'penarikan', 50000, '2026-03-20', $kasir->id);
        $sukarela2 = $this->catat($anggota, 'sukarela', 25000, '2026-04-05', $kasir->id);

        $saldo = $this->simpanan()->saldoMember($anggota);
        $this->assertSame(100000.0, $saldo['pokok']);
        $this->assertSame(20000.0, $saldo['wajib']);
        $this->assertSame(125000.0, $saldo['sukarela']); // 150.000 - 50.000 + 25.000
        $this->assertSame(245000.0, $saldo['total']);

        // Saldo berjalan sukarela.
        $berjalan = $this->simpanan()->riwayatBerjalan($anggota)->keyBy('id');
        $this->assertSame(0.0, (float) $berjalan->first()->saldo_sukarela_setelah);
        $this->assertSame(150000.0, (float) $berjalan[$sukarela1->id]->saldo_sukarela_setelah);
        $this->assertSame(100000.0, (float) $berjalan[$sukarela1->id + 1]->saldo_sukarela_setelah);
        $this->assertSame(125000.0, (float) $berjalan[$sukarela2->id]->saldo_sukarela_setelah);

        // Halaman per anggota (pengawas hanya melihat).
        $this->actingAs($pengawas)
            ->get('/simpanan/anggota/'.$anggota->id)
            ->assertOk()
            ->assertSee('Simpanan Pokok')
            ->assertSee('Simpanan Wajib')
            ->assertSee('Simpanan Sukarela')
            ->assertSee('Rp 100.000')
            ->assertSee('Rp 20.000')
            ->assertSee('Rp 125.000')
            ->assertSee('Rp 245.000')
            ->assertSee('SIM-2026-000003')
            ->assertSee($sukarela1->nomor_transaksi);

        // Filter jenis sukarela saja.
        $this->actingAs($pengawas)
            ->get('/simpanan/anggota/'.$anggota->id.'?jenis=sukarela')
            ->assertOk()
            ->assertSee('SIM-2026-000003')
            ->assertSee('SIM-2026-000005')
            ->assertDontSee('SIM-2026-000004');

        // Filter tanggal.
        $this->actingAs($pengawas)
            ->get('/simpanan/anggota/'.$anggota->id.'?tanggal_mulai=2026-04-01&tanggal_selesai=2026-04-30')
            ->assertOk()
            ->assertSee('SIM-2026-000005')
            ->assertDontSee('SIM-2026-000003')
            ->assertDontSee('SIM-2026-000001');
    }

    public function test_daftar_transaksi_dengan_filter_dan_ringkasan_periode(): void
    {
        $kasir = $this->pengguna('kasir');
        $bendahara = $this->pengguna('bendahara');
        $andi = $this->anggota(['nama' => 'Andi Saputra']);
        $siti = $this->anggota(['nama' => 'Siti Rohmah']);

        $this->catat($andi, 'pokok', 100000, '2026-02-01', $kasir->id);
        $this->catat($andi, 'sukarela', 200000, '2026-03-10', $bendahara->id);
        $this->catat($andi, 'penarikan', 50000, '2026-03-15', $kasir->id);
        $this->catat($siti, 'wajib', 20000, '2026-03-10', $bendahara->id);
        $this->catat($siti, 'sukarela', 75000, '2026-04-10', $kasir->id);

        // Semua data: setoran 395.000, penarikan 50.000.
        $this->actingAs($kasir)
            ->get('/simpanan')
            ->assertOk()
            ->assertSee('SIM-2026-000001')
            ->assertSee('SIM-2026-000005')
            ->assertSee('Rp 395.000')
            ->assertSee('Rp 50.000')
            ->assertSee('Rp 345.000');

        // Filter periode Maret 2026.
        $respons = $this->actingAs($kasir)->get('/simpanan?tanggal_mulai=2026-03-01&tanggal_selesai=2026-03-31');
        $respons->assertOk()
            ->assertSee('SIM-2026-000002')
            ->assertSee('SIM-2026-000004')
            ->assertDontSee('SIM-2026-000001')
            ->assertDontSee('SIM-2026-000005');
        $ringkasan = $respons->viewData('ringkasan');
        $this->assertSame(220000.0, $ringkasan['setoran']);
        $this->assertSame(50000.0, $ringkasan['penarikan']);
        $this->assertSame(170000.0, $ringkasan['bersih']);
        $this->assertSame(3, $ringkasan['jumlah']);

        // Filter jenis penarikan.
        $this->actingAs($kasir)
            ->get('/simpanan?jenis=penarikan')
            ->assertOk()
            ->assertSee('SIM-2026-000003')
            ->assertDontSee('SIM-2026-000001');

        // Filter anggota.
        $this->actingAs($kasir)
            ->get('/simpanan?anggota='.urlencode('Siti Rohmah'))
            ->assertOk()
            ->assertSee('SIM-2026-000004')
            ->assertDontSee('SIM-2026-000001');

        // Pencarian nomor transaksi.
        $this->actingAs($kasir)
            ->get('/simpanan?q=SIM-2026-000005')
            ->assertOk()
            ->assertSee('SIM-2026-000005')
            ->assertDontSee('SIM-2026-000004');
    }

    public function test_halaman_cetak_bukti_transaksi_memuat_kop_dan_data_transaksi(): void
    {
        $kasir = $this->pengguna('kasir', ['name' => 'Rina Kasir']);
        $pengawas = $this->pengguna('pengawas');
        $anggota = $this->anggota(['nama' => 'Budi Santoso']);
        $transaksi = $this->catat($anggota, 'sukarela', 125000, '2026-05-20', $kasir->id);

        $this->actingAs($pengawas)
            ->get('/simpanan/'.$transaksi->id.'/cetak')
            ->assertOk()
            ->assertSee('BUKTI TRANSAKSI SIMPANAN')
            ->assertSee($transaksi->nomor_transaksi)
            ->assertSee('Budi Santoso')
            ->assertSee($anggota->nomor_anggota)
            ->assertSee('Rp 125.000')
            ->assertSee('Seratus dua puluh lima ribu rupiah')
            ->assertSee('Rina Kasir')
            ->assertSee('Koperasi Desa Sukamaju Sejahtera')
            ->assertSee('Jl. Raya Sukamaju No. 12')
            ->assertSee('AHU-0012345.AH.01.31.TAHUN 2024')
            ->assertSee('Cetak / Simpan PDF');

        // Pengawas tidak bisa membuka halaman pencatatan.
        $this->actingAs($pengawas)->get('/simpanan/'.$transaksi->id.'/cetak')->assertOk();
        $this->actingAs($pengawas)->get('/simpanan/baru')->assertForbidden();
    }

    public function test_hak_akses_modul_simpanan_sesuai_peran(): void
    {
        $anggota = $this->anggota();
        $transaksi = $this->catat($anggota, 'sukarela', 80000, '2026-03-01', $this->pengguna('kasir')->id);

        // Pengawas: hanya lihat.
        $pengawas = $this->pengguna('pengawas');
        $this->actingAs($pengawas)->get('/simpanan')->assertOk();
        $this->actingAs($pengawas)->get('/simpanan/anggota/'.$anggota->id)->assertOk();
        $this->actingAs($pengawas)->get('/simpanan/koreksi')->assertOk();
        $this->actingAs($pengawas)->get('/simpanan/baru')->assertForbidden();
        $this->actingAs($pengawas)->get('/simpanan/wajib-massal')->assertForbidden();
        $this->actingAs($pengawas)->post('/simpanan', ['member_id' => $anggota->id, 'jenis' => 'sukarela', 'jumlah' => 1000, 'tanggal' => '2026-03-02'])->assertForbidden();
        $this->actingAs($pengawas)->post('/simpanan/wajib-massal', [])->assertForbidden();
        $this->actingAs($pengawas)->get('/simpanan/'.$transaksi->id.'/koreksi')->assertForbidden();
        $this->actingAs($pengawas)->post('/simpanan/'.$transaksi->id.'/koreksi', ['tipe' => 'pembatalan', 'alasan' => 'Coba'])->assertForbidden();

        // Kasir: catat, tetapi tidak boleh koreksi/approve.
        $kasir = $this->pengguna('kasir');
        $this->actingAs($kasir)->get('/simpanan/baru')->assertOk();
        $this->actingAs($kasir)->get('/simpanan/wajib-massal')->assertOk();
        $this->actingAs($kasir)->get('/simpanan/'.$transaksi->id.'/koreksi')->assertForbidden();
        $this->actingAs($kasir)->post('/simpanan/'.$transaksi->id.'/koreksi', ['tipe' => 'pembatalan', 'alasan' => 'Coba'])->assertForbidden();

        // Ketua: lihat & setujui koreksi, tetapi tidak mencatat atau mengajukan koreksi.
        $ketua = $this->pengguna('ketua');
        $this->actingAs($ketua)->get('/simpanan')->assertOk();
        $this->actingAs($ketua)->get('/simpanan/koreksi')->assertOk();
        $this->actingAs($ketua)->get('/simpanan/baru')->assertForbidden();
        $this->actingAs($ketua)->get('/simpanan/wajib-massal')->assertForbidden();
        $this->actingAs($ketua)->get('/simpanan/'.$transaksi->id.'/koreksi')->assertForbidden();

        // Bendahara: catat & ajukan koreksi, tetapi tidak menyetujui.
        $bendahara = $this->pengguna('bendahara');
        $this->actingAs($bendahara)->get('/simpanan/baru')->assertOk();
        $this->actingAs($bendahara)->get('/simpanan/wajib-massal')->assertOk();
        $this->actingAs($bendahara)->get('/simpanan/'.$transaksi->id.'/koreksi')->assertOk();
        $koreksi = SavingsCorrection::create([
            'savings_transaction_id' => $transaksi->id,
            'tipe' => 'pembatalan',
            'alasan' => 'Uji akses',
            'status' => 'menunggu',
            'diajukan_oleh' => $bendahara->id,
        ]);
        $this->actingAs($bendahara)->post('/simpanan/koreksi/'.$koreksi->id.'/setujui')->assertForbidden();

        // Super admin: semua izin.
        $admin = $this->pengguna('super_admin');
        $this->actingAs($admin)->get('/simpanan/baru')->assertOk();
        $this->actingAs($admin)->get('/simpanan/koreksi')->assertOk();
        $this->actingAs($admin)->post('/simpanan/koreksi/'.$koreksi->id.'/tolak', ['catatan_keputusan' => 'Ditolak admin'])->assertRedirect(route('savings.corrections.index'));
    }
}
