<?php

namespace Tests\Feature;

use App\Models\SavingsTransaction;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavingsMassalTest extends TestCase
{
    use RefreshDatabase;

    public function test_catat_simpanan_wajib_massal_untuk_semua_anggota_aktif_beberapa_bulan(): void
    {
        $kasir = $this->pengguna('kasir');
        $a = $this->anggota(['nama' => 'Ani Aktif', 'status' => 'aktif']);
        $b = $this->anggota(['nama' => 'Budi Aktif', 'status' => 'aktif']);
        $c = $this->anggota(['nama' => 'Citra Nonaktif', 'status' => 'nonaktif']);

        $this->actingAs($kasir)
            ->get('/simpanan/wajib-massal')
            ->assertOk()
            ->assertSee('Simpanan Wajib Massal')
            ->assertSee('Ani Aktif')
            ->assertSee('Budi Aktif')
            ->assertDontSee('Citra Nonaktif');

        $respons = $this->actingAs($kasir)->post('/simpanan/wajib-massal', [
            'bulan_mulai' => '2026-01',
            'jumlah_bulan' => 2,
            'pilihan' => 'semua',
        ]);

        $respons->assertRedirect(route('savings.wajib.form'));
        $hasil = session('hasil_wajib');
        $this->assertSame(4, $hasil['berhasil']);
        $this->assertSame(0, $hasil['dilewati']);
        $this->assertSame(80000.0, (float) $hasil['total']);
        $this->assertSame('2026-01', $hasil['bulan_mulai']);
        $this->assertSame(2, $hasil['jumlah_bulan']);

        // 2 anggota aktif × 2 bulan = 4 transaksi, nonaktif tidak dibuatkan.
        $this->assertSame(4, SavingsTransaction::count());
        $this->assertSame(2, SavingsTransaction::where('member_id', $a->id)->count());
        $this->assertSame(2, SavingsTransaction::where('member_id', $b->id)->count());
        $this->assertSame(0, SavingsTransaction::where('member_id', $c->id)->count());

        foreach (SavingsTransaction::all() as $t) {
            $this->assertSame('wajib', $t->jenis);
            $this->assertSame(20000.0, (float) $t->jumlah);
            $this->assertSame('sah', $t->status);
            $this->assertSame($kasir->id, $t->created_by);
            $this->assertMatchesRegularExpression('/^SIM-2026-\d{6}$/', $t->nomor_transaksi);
        }

        $this->assertTrue(SavingsTransaction::where('member_id', $a->id)->whereDate('tanggal', '2026-01-10')->where('keterangan', 'Simpanan wajib Januari 2026')->exists());
        $this->assertTrue(SavingsTransaction::where('member_id', $b->id)->whereDate('tanggal', '2026-02-10')->where('keterangan', 'Simpanan wajib Februari 2026')->exists());
        $this->assertSame(
            SavingsTransaction::count(),
            SavingsTransaction::distinct()->count('nomor_transaksi'),
            'Setiap transaksi massal harus punya nomor unik.'
        );
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'wajib_massal', 'user_id' => $kasir->id]);
    }

    public function test_proses_ulang_bulan_yang_sama_melewati_transaksi_yang_sudah_tercatat(): void
    {
        $kasir = $this->pengguna('kasir');
        $a = $this->anggota(['nama' => 'Ani Aktif', 'status' => 'aktif']);

        $this->actingAs($kasir)->post('/simpanan/wajib-massal', [
            'bulan_mulai' => '2026-03',
            'jumlah_bulan' => 1,
            'pilihan' => 'semua',
        ])->assertRedirect(route('savings.wajib.form'));

        $this->assertSame(1, SavingsTransaction::count());

        // Jalankan lagi untuk bulan yang sama: tidak boleh dobel.
        $this->actingAs($kasir)->post('/simpanan/wajib-massal', [
            'bulan_mulai' => '2026-03',
            'jumlah_bulan' => 2, // Maret sudah ada, April belum
            'pilihan' => 'semua',
        ])->assertRedirect(route('savings.wajib.form'));

        $hasil = session('hasil_wajib');
        $this->assertSame(1, $hasil['berhasil']);
        $this->assertSame(1, $hasil['dilewati']);
        $this->assertStringContainsString('sudah tercatat', $hasil['rincian'][0]['pesan']);
        $this->assertSame(2, SavingsTransaction::where('member_id', $a->id)->count());
        $this->assertTrue(SavingsTransaction::where('member_id', $a->id)->whereDate('tanggal', '2026-04-10')->exists());
    }

    public function test_catat_simpanan_wajib_massal_untuk_anggota_terpilih_saja(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $a = $this->anggota(['nama' => 'Ani Aktif', 'status' => 'aktif']);
        $b = $this->anggota(['nama' => 'Budi Aktif', 'status' => 'aktif']);
        $c = $this->anggota(['nama' => 'Citra Aktif', 'status' => 'aktif']);

        $respons = $this->actingAs($bendahara)->post('/simpanan/wajib-massal', [
            'bulan_mulai' => '2026-02',
            'jumlah_bulan' => 1,
            'pilihan' => 'terpilih',
            'member_ids' => [$a->id, $c->id],
        ]);

        $respons->assertRedirect(route('savings.wajib.form'));
        $hasil = session('hasil_wajib');
        $this->assertSame(2, $hasil['berhasil']);
        $this->assertSame(0, $hasil['dilewati']);
        $this->assertSame(2, SavingsTransaction::count());
        $this->assertSame(1, SavingsTransaction::where('member_id', $a->id)->count());
        $this->assertSame(1, SavingsTransaction::where('member_id', $c->id)->count());
        $this->assertSame(0, SavingsTransaction::where('member_id', $b->id)->count());
    }

    public function test_pilihan_anggota_terpilih_wajib_memilih_minimal_satu_anggota(): void
    {
        $kasir = $this->pengguna('kasir');
        $this->anggota(['nama' => 'Ani Aktif', 'status' => 'aktif']);

        $this->actingAs($kasir)
            ->from('/simpanan/wajib-massal')
            ->post('/simpanan/wajib-massal', [
                'bulan_mulai' => '2026-02',
                'jumlah_bulan' => 1,
                'pilihan' => 'terpilih',
            ])
            ->assertRedirect('/simpanan/wajib-massal')
            ->assertSessionHasErrors('member_ids');

        $this->assertSame(0, SavingsTransaction::count());
    }

    public function test_nominal_massal_mengikuti_pengaturan_simpanan_wajib(): void
    {
        Pengaturan::set('simpanan_wajib', '30000');
        $kasir = $this->pengguna('kasir');
        $this->anggota(['nama' => 'Ani Aktif', 'status' => 'aktif']);

        $this->actingAs($kasir)
            ->get('/simpanan/wajib-massal')
            ->assertOk()
            ->assertSee('Rp 30.000');

        $this->actingAs($kasir)->post('/simpanan/wajib-massal', [
            'bulan_mulai' => '2026-05',
            'jumlah_bulan' => 1,
            'pilihan' => 'semua',
        ])->assertRedirect(route('savings.wajib.form'));

        $this->assertDatabaseHas('savings_transactions', [
            'jenis' => 'wajib',
            'jumlah' => '30000.00',
        ]);
    }

    public function test_anggota_nonaktif_yang_dikirim_manual_dilewati_dengan_ringkasan(): void
    {
        $kasir = $this->pengguna('kasir');
        $aktif = $this->anggota(['nama' => 'Ani Aktif', 'status' => 'aktif']);
        $keluar = $this->anggota(['nama' => 'Dodi Keluar', 'status' => 'keluar']);

        $this->actingAs($kasir)->post('/simpanan/wajib-massal', [
            'bulan_mulai' => '2026-06',
            'jumlah_bulan' => 1,
            'pilihan' => 'terpilih',
            'member_ids' => [$aktif->id, $keluar->id],
        ])->assertRedirect(route('savings.wajib.form'));

        $hasil = session('hasil_wajib');
        $this->assertSame(1, $hasil['berhasil']);
        $this->assertSame(1, $hasil['dilewati']);
        $this->assertStringContainsString('bukan anggota aktif', $hasil['rincian'][0]['pesan']);
        $this->assertSame(1, SavingsTransaction::where('member_id', $aktif->id)->count());
        $this->assertSame(0, SavingsTransaction::where('member_id', $keluar->id)->count());

        // Halaman menampilkan ringkasan hasil.
        $this->actingAs($kasir)->get('/simpanan/wajib-massal')
            ->assertOk()
            ->assertSee('Hasil Pencatatan')
            ->assertSee('1 transaksi')
            ->assertSee('Dodi Keluar');
    }
}
