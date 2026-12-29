<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\SavingsCorrection;
use App\Models\SavingsTransaction;
use App\Services\SavingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavingsCorrectionTest extends TestCase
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

    public function test_bendahara_mengajukan_pembatalan_dan_ketua_menyetujui(): void
    {
        $kasir = $this->pengguna('kasir');
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $anggota = $this->anggota(['nama' => 'Sri Wahyuni']);
        $transaksi = $this->catat($anggota, 'sukarela', 200000, '2026-03-10', $kasir->id);

        $this->actingAs($bendahara)
            ->get('/simpanan/'.$transaksi->id.'/koreksi')
            ->assertOk()
            ->assertSee($transaksi->nomor_transaksi)
            ->assertSee('Koreksi / Pembatalan Transaksi');

        $this->actingAs($bendahara)
            ->post('/simpanan/'.$transaksi->id.'/koreksi', [
                'tipe' => 'pembatalan',
                'alasan' => 'Setoran ganda tercatat dua kali',
            ])
            ->assertRedirect(route('savings.corrections.index'));

        $koreksi = SavingsCorrection::firstOrFail();
        $this->assertSame('menunggu', $koreksi->status);
        $this->assertSame('pembatalan', $koreksi->tipe);
        $this->assertSame($bendahara->id, $koreksi->diajukan_oleh);

        // Sebelum disetujui, transaksi tetap sah dan saldo belum berubah.
        $this->assertSame('sah', $transaksi->fresh()->status);
        $this->assertSame(200000.0, $this->simpanan()->saldoMember($anggota)['sukarela']);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ajukan_koreksi', 'user_id' => $bendahara->id]);

        // Bendahara tidak boleh menyetujui pengajuannya sendiri.
        $this->actingAs($bendahara)
            ->post('/simpanan/koreksi/'.$koreksi->id.'/setujui')
            ->assertForbidden();

        // Ketua melihat daftar lalu menyetujui.
        $this->actingAs($ketua)
            ->get('/simpanan/koreksi')
            ->assertOk()
            ->assertSee('Koreksi & Pembatalan Simpanan')
            ->assertSee('Setoran ganda tercatat dua kali')
            ->assertSee('Sri Wahyuni')
            ->assertSee('Setujui');

        $this->actingAs($ketua)
            ->post('/simpanan/koreksi/'.$koreksi->id.'/setujui', ['catatan_keputusan' => 'Benar, setoran ganda.'])
            ->assertRedirect(route('savings.corrections.index'));

        $koreksi->refresh();
        $this->assertSame('disetujui', $koreksi->status);
        $this->assertSame($ketua->id, $koreksi->diputuskan_oleh);
        $this->assertNotNull($koreksi->diputuskan_at);
        $this->assertSame('Benar, setoran ganda.', $koreksi->catatan_keputusan);

        // Transaksi asal tidak dihapus, hanya berubah status.
        $this->assertDatabaseHas('savings_transactions', [
            'id' => $transaksi->id,
            'status' => 'dibatalkan',
            'jumlah' => '200000.00',
        ]);
        $this->assertSame(1, SavingsTransaction::count());
        $this->assertSame(0.0, $this->simpanan()->saldoMember($anggota)['sukarela']);
        $this->assertSame(0.0, $this->simpanan()->totalSaldoSemua());
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'setujui_koreksi', 'user_id' => $ketua->id]);
    }

    public function test_koreksi_jumlah_menghasilkan_transaksi_pengganti_setelah_disetujui(): void
    {
        $kasir = $this->pengguna('kasir');
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $anggota = $this->anggota();
        $transaksi = $this->catat($anggota, 'sukarela', 200000, '2026-03-10', $kasir->id);

        $this->actingAs($bendahara)
            ->post('/simpanan/'.$transaksi->id.'/koreksi', [
                'tipe' => 'koreksi',
                'alasan' => 'Salah ketik jumlah setoran',
                'jumlah' => 275000,
                'tanggal' => '2026-03-12',
                'keterangan' => 'Setoran tunai dikoreksi',
            ])
            ->assertRedirect(route('savings.corrections.index'));

        $koreksi = SavingsCorrection::firstOrFail();
        $this->assertSame('koreksi', $koreksi->tipe);
        $this->assertSame(275000.0, (float) $koreksi->data_baru['jumlah']);
        $this->assertSame('2026-03-12', $koreksi->data_baru['tanggal']);

        $this->actingAs($ketua)
            ->post('/simpanan/koreksi/'.$koreksi->id.'/setujui')
            ->assertRedirect(route('savings.corrections.index'));

        $transaksi->refresh();
        $this->assertSame('dikoreksi', $transaksi->status);

        $pengganti = SavingsTransaction::where('koreksi_dari_id', $transaksi->id)->firstOrFail();
        $this->assertSame('sah', $pengganti->status);
        $this->assertSame(275000.0, (float) $pengganti->jumlah);
        $this->assertSame('2026-03-12', $pengganti->tanggal->toDateString());
        $this->assertSame('sukarela', $pengganti->jenis);
        $this->assertStringContainsString('Koreksi dari '.$transaksi->nomor_transaksi, $pengganti->keterangan);
        $this->assertNotSame($transaksi->nomor_transaksi, $pengganti->nomor_transaksi);
        $this->assertSame('SIM-2026-000002', $pengganti->nomor_transaksi);

        // Saldo hanya menghitung transaksi pengganti.
        $this->assertSame(275000.0, $this->simpanan()->saldoMember($anggota)['sukarela']);
        $this->assertSame(2, SavingsTransaction::count());
    }

    public function test_ketua_menolak_koreksi_maka_transaksi_tidak_berubah(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $anggota = $this->anggota();
        $transaksi = $this->catat($anggota, 'sukarela', 100000, '2026-03-10', $bendahara->id);

        $this->actingAs($bendahara)->post('/simpanan/'.$transaksi->id.'/koreksi', [
            'tipe' => 'pembatalan',
            'alasan' => 'Merasa salah catat',
        ])->assertRedirect(route('savings.corrections.index'));

        $koreksi = SavingsCorrection::firstOrFail();

        $this->actingAs($ketua)
            ->post('/simpanan/koreksi/'.$koreksi->id.'/tolak', ['catatan_keputusan' => 'Setoran sesuai bukti kas.'])
            ->assertRedirect(route('savings.corrections.index'));

        $koreksi->refresh();
        $this->assertSame('ditolak', $koreksi->status);
        $this->assertSame($ketua->id, $koreksi->diputuskan_oleh);
        $this->assertSame('sah', $transaksi->fresh()->status);
        $this->assertSame(100000.0, $this->simpanan()->saldoMember($anggota)['sukarela']);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tolak_koreksi', 'user_id' => $ketua->id]);
    }

    public function test_pembatalan_yang_membuat_saldo_sukarela_negatif_ditolak_saat_persetujuan(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $anggota = $this->anggota();

        $setoran = $this->catat($anggota, 'sukarela', 100000, '2026-03-01', $bendahara->id);
        $this->catat($anggota, 'penarikan', 80000, '2026-03-05', $bendahara->id);
        $this->assertSame(20000.0, $this->simpanan()->saldoMember($anggota)['sukarela']);

        $this->actingAs($bendahara)->post('/simpanan/'.$setoran->id.'/koreksi', [
            'tipe' => 'pembatalan',
            'alasan' => 'Salah catat setoran',
        ])->assertRedirect(route('savings.corrections.index'));

        $koreksi = SavingsCorrection::firstOrFail();

        $this->actingAs($ketua)
            ->from('/simpanan/koreksi')
            ->post('/simpanan/koreksi/'.$koreksi->id.'/setujui')
            ->assertRedirect('/simpanan/koreksi')
            ->assertSessionHasErrors('koreksi');

        // Gagal diterapkan: transaksi tetap sah, pengajuan masih menunggu.
        $this->assertSame('sah', $setoran->fresh()->status);
        $this->assertSame('menunggu', $koreksi->fresh()->status);
        $this->assertSame(20000.0, $this->simpanan()->saldoMember($anggota)['sukarela']);
    }

    public function test_pengajuan_ganda_untuk_transaksi_yang_sama_ditolak(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $anggota = $this->anggota();
        $transaksi = $this->catat($anggota, 'sukarela', 100000, '2026-03-10', $bendahara->id);

        $this->actingAs($bendahara)->post('/simpanan/'.$transaksi->id.'/koreksi', [
            'tipe' => 'pembatalan',
            'alasan' => 'Alasan pertama',
        ])->assertRedirect(route('savings.corrections.index'));

        $this->actingAs($bendahara)
            ->from('/simpanan/'.$transaksi->id.'/koreksi')
            ->post('/simpanan/'.$transaksi->id.'/koreksi', [
                'tipe' => 'pembatalan',
                'alasan' => 'Alasan kedua',
            ])
            ->assertRedirect('/simpanan/'.$transaksi->id.'/koreksi')
            ->assertSessionHasErrors('umum');

        $this->assertSame(1, SavingsCorrection::count());

        // Halaman koreksi menampilkan pesan bahwa pengajuan masih menunggu.
        $this->actingAs($bendahara)
            ->get('/simpanan/'.$transaksi->id.'/koreksi')
            ->assertOk()
            ->assertSee('menunggu persetujuan');
    }

    public function test_pengajuan_koreksi_wajib_menyertakan_alasan_dan_transaksi_tidak_sah_tidak_bisa_dikoreksi(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $anggota = $this->anggota();
        $transaksi = $this->catat($anggota, 'sukarela', 100000, '2026-03-10', $bendahara->id);

        // Alasan kosong / terlalu pendek ditolak.
        $this->actingAs($bendahara)
            ->from('/simpanan/'.$transaksi->id.'/koreksi')
            ->post('/simpanan/'.$transaksi->id.'/koreksi', ['tipe' => 'pembatalan', 'alasan' => 'abc'])
            ->assertRedirect('/simpanan/'.$transaksi->id.'/koreksi')
            ->assertSessionHasErrors('alasan');

        // Koreksi data tanpa jumlah baru ditolak.
        $this->actingAs($bendahara)
            ->from('/simpanan/'.$transaksi->id.'/koreksi')
            ->post('/simpanan/'.$transaksi->id.'/koreksi', ['tipe' => 'koreksi', 'alasan' => 'Salah jumlah'])
            ->assertRedirect('/simpanan/'.$transaksi->id.'/koreksi')
            ->assertSessionHasErrors('jumlah');

        $this->assertSame(0, SavingsCorrection::count());

        // Batalkan lewat persetujuan, lalu transaksi tidak bisa dikoreksi lagi.
        $this->actingAs($bendahara)->post('/simpanan/'.$transaksi->id.'/koreksi', [
            'tipe' => 'pembatalan',
            'alasan' => 'Setoran tidak jadi',
        ])->assertRedirect(route('savings.corrections.index'));
        $koreksi = SavingsCorrection::firstOrFail();
        $this->actingAs($ketua)->post('/simpanan/koreksi/'.$koreksi->id.'/setujui')->assertRedirect(route('savings.corrections.index'));

        $this->actingAs($bendahara)
            ->get('/simpanan/'.$transaksi->id.'/koreksi')
            ->assertOk()
            ->assertSee('tidak dapat dikoreksi atau dibatalkan lagi');
    }

    public function test_halaman_cetak_menandai_transaksi_dibatalkan_dan_hasil_koreksi(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $anggota = $this->anggota(['nama' => 'Joko Susilo']);
        $transaksi = $this->catat($anggota, 'sukarela', 100000, '2026-03-10', $bendahara->id);

        $this->actingAs($bendahara)->post('/simpanan/'.$transaksi->id.'/koreksi', [
            'tipe' => 'koreksi',
            'alasan' => 'Salah jumlah setoran',
            'jumlah' => 175000,
            'tanggal' => '2026-03-11',
            'keterangan' => 'Setoran tunai',
        ])->assertRedirect(route('savings.corrections.index'));
        $koreksi = SavingsCorrection::firstOrFail();
        $this->actingAs($ketua)->post('/simpanan/koreksi/'.$koreksi->id.'/setujui')->assertRedirect(route('savings.corrections.index'));

        // Transaksi asal ditandai DIKOREKSI dan tidak dihitung dalam saldo.
        $this->actingAs($ketua)
            ->get('/simpanan/'.$transaksi->id.'/cetak')
            ->assertOk()
            ->assertSee('DIKOREKSI')
            ->assertSee('tidak dihitung dalam saldo')
            ->assertSee('Salah jumlah setoran');

        $pengganti = SavingsTransaction::where('koreksi_dari_id', $transaksi->id)->firstOrFail();
        $this->actingAs($ketua)
            ->get('/simpanan/'.$pengganti->id.'/cetak')
            ->assertOk()
            ->assertSee('BUKTI TRANSAKSI SIMPANAN')
            ->assertSee('Rp 175.000')
            ->assertSee('merupakan hasil koreksi')
            ->assertSee($transaksi->nomor_transaksi)
            ->assertSee('Rp 175.000');
    }

    public function test_dasbor_menghitung_simpanan_hanya_dari_transaksi_sah(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $anggota = $this->anggota();

        $this->catat($anggota, 'pokok', 100000, now()->toDateString(), $bendahara->id);
        $this->catat($anggota, 'sukarela', 150000, now()->toDateString(), $bendahara->id);
        $sukarela = $this->catat($anggota, 'sukarela', 50000, now()->toDateString(), $bendahara->id);
        $this->catat($anggota, 'penarikan', 50000, now()->toDateString(), $bendahara->id);

        // Sebelum pembatalan: pokok 100.000 + sukarela 150.000 + 50.000 - penarikan 50.000 = 250.000.
        $respons = $this->actingAs($ketua)->get('/dasbor')->assertOk();
        $this->assertSame(250000.0, $respons->viewData('totalSimpanan'));
        $this->assertSame(250000.0, $respons->viewData('simpananBulanIni'));
        $grafik = collect($respons->viewData('grafik'));
        $this->assertSame(250000.0, (float) $grafik->last()['simpanan']);

        // Batalkan setoran sukarela 50.000: dasbor turun menjadi 200.000.
        $this->actingAs($bendahara)->post('/simpanan/'.$sukarela->id.'/koreksi', [
            'tipe' => 'pembatalan',
            'alasan' => 'Salah catat setoran',
        ])->assertRedirect(route('savings.corrections.index'));
        $koreksi = SavingsCorrection::firstOrFail();
        $this->actingAs($ketua)->post('/simpanan/koreksi/'.$koreksi->id.'/setujui')->assertRedirect(route('savings.corrections.index'));

        $respons = $this->actingAs($ketua)->get('/dasbor')->assertOk();
        $this->assertSame(200000.0, $respons->viewData('totalSimpanan'));
        $this->assertSame(200000.0, $respons->viewData('simpananBulanIni'));
        $grafik = collect($respons->viewData('grafik'));
        $this->assertSame(200000.0, (float) $grafik->last()['simpanan']);
        $respons->assertSee('Rp 200.000');
    }
}
