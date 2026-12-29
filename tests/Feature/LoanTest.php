<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Services\LoanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LoanTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function layanan(): LoanService
    {
        return app(LoanService::class);
    }

    public function test_simulasi_bunga_flat_tanpa_menyimpan_data(): void
    {
        $hasil = $this->layanan()->simulasi(1200000, 12, 'flat', 12, '2026-01-15');

        $this->assertCount(12, $hasil['angsuran']);
        $this->assertEqualsWithDelta(112000, $hasil['angsuran_per_bulan'], 0.01);
        $this->assertEqualsWithDelta(144000, $hasil['total_bunga'], 0.01);
        $this->assertEqualsWithDelta(1344000, $hasil['total_bayar'], 0.01);
        $this->assertEqualsWithDelta(1200000, $hasil['total_pokok'], 0.01);

        $pertama = $hasil['angsuran'][0];
        $this->assertSame(1, $pertama['ke']);
        $this->assertSame('2026-02-15', $pertama['tanggal']);
        $this->assertEqualsWithDelta(100000, $pertama['pokok'], 0.01);
        $this->assertEqualsWithDelta(12000, $pertama['bunga'], 0.01);
        $this->assertEqualsWithDelta(112000, $pertama['total'], 0.01);

        $this->assertSame(0, Loan::count(), 'Simulasi tidak boleh menyimpan data.');
    }

    public function test_simulasi_bunga_efektif_menurun_dan_pokok_habis(): void
    {
        $hasil = $this->layanan()->simulasi(1200000, 12, 'efektif', 12, '2026-01-15');

        $this->assertCount(12, $hasil['angsuran']);
        $this->assertEqualsWithDelta(1200000, $hasil['total_pokok'], 0.01);

        // Bunga bulan pertama = 1% x 1.200.000 = 12.000 dan terus menurun.
        $this->assertEqualsWithDelta(12000, $hasil['angsuran'][0]['bunga'], 0.01);
        $this->assertGreaterThan($hasil['angsuran'][11]['bunga'], $hasil['angsuran'][0]['bunga']);
        $this->assertLessThan($hasil['total_bunga_flat'] ?? 144000, $hasil['total_bunga']);

        $pokok = 0.0;
        foreach ($hasil['angsuran'] as $i => $baris) {
            $this->assertSame($i + 1, $baris['ke']);
            $this->assertEqualsWithDelta($baris['pokok'] + $baris['bunga'], $baris['total'], 0.01);
            $this->assertGreaterThan(0, $baris['pokok']);
            $pokok += $baris['pokok'];
        }
        $this->assertEqualsWithDelta(1200000, $pokok, 0.01);

        $this->assertEqualsWithDelta($hasil['total_pokok'] + $hasil['total_bunga'], $hasil['total_bayar'], 0.01);
    }

    public function test_halaman_simulasi_menampilkan_hasil_dan_tidak_menyimpan(): void
    {
        $pengawas = $this->pengguna('pengawas');

        $this->actingAs($pengawas)
            ->get('/pinjaman/simulasi')
            ->assertOk()
            ->assertSee('Simulasi Angsuran Pinjaman')
            ->assertSee('Belum ada simulasi');

        $this->actingAs($pengawas)
            ->get('/pinjaman/simulasi?jumlah=1200000&tenor_bulan=12&jenis_bunga=flat&bunga_persen=12&tanggal_mulai=2026-01-15')
            ->assertOk()
            ->assertSee('Rincian Jadwal Angsuran')
            ->assertSee('Rp 112.000')
            ->assertSee('Rp 144.000')
            ->assertSee('Rp 1.344.000')
            ->assertSee('15 Februari 2026');

        $this->assertSame(0, Loan::count());
        $this->actingAs($pengawas)->get('/pinjaman/ajukan')->assertForbidden();
    }

    public function test_kasir_mengajukan_pinjaman_dengan_nomor_otomatis(): void
    {
        Carbon::setTestNow('2026-04-10 09:00:00');
        $kasir = $this->pengguna('kasir');
        $anggota = $this->anggota(['nama' => 'Bambang Sutrisno']);

        $this->actingAs($kasir)
            ->get('/pinjaman/ajukan')
            ->assertOk()
            ->assertSee('Ajukan Pinjaman')
            ->assertSee('Bambang Sutrisno');

        $this->actingAs($kasir)
            ->post('/pinjaman', [
                'member_id' => $anggota->id,
                'pokok' => 1200000,
                'tenor_bulan' => 12,
                'jenis_bunga' => 'flat',
                'bunga_persen' => 12,
                'tanggal_pengajuan' => '2026-04-10',
                'tujuan' => 'Modal usaha',
                'agunan' => 'BPKB sepeda motor',
                'keterangan' => 'Pengajuan pertama',
            ])
            ->assertRedirect();

        $pinjaman = Loan::firstOrFail();
        $this->assertSame('PIN-2026-0001', $pinjaman->nomor_pinjaman);
        $this->assertSame('diajukan', $pinjaman->status);
        $this->assertSame($kasir->id, $pinjaman->diajukan_oleh);
        $this->assertSame($kasir->id, $pinjaman->created_by);
        $this->assertSame('Modal usaha', $pinjaman->tujuan);
        $this->assertSame('BPKB sepeda motor', $pinjaman->agunan);
        $this->assertSame('2026-04-10', $pinjaman->tanggal_pengajuan->toDateString());
        $this->assertEqualsWithDelta(1200000, (float) $pinjaman->pokok, 0.01);
        $this->assertSame(0, $pinjaman->installments()->count(), 'Jadwal belum dibuat sebelum disetujui.');
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ajukan_pinjaman', 'user_id' => $kasir->id]);

        // Pengajuan kedua mendapat nomor urut berikutnya.
        $this->actingAs($kasir)->post('/pinjaman', [
            'member_id' => $anggota->id,
            'pokok' => 500000,
            'tenor_bulan' => 6,
            'jenis_bunga' => 'efektif',
            'bunga_persen' => '',
            'tanggal_pengajuan' => '2026-04-11',
            'tujuan' => 'Biaya pendidikan',
        ])->assertRedirect();

        $kedua = Loan::where('nomor_pinjaman', 'PIN-2026-0002')->firstOrFail();
        $this->assertEqualsWithDelta(12, (float) $kedua->bunga_persen, 0.01, 'Bunga kosong memakai default Pengaturan.');
        $this->assertSame('efektif', $kedua->jenis_bunga);
    }

    public function test_pengajuan_divalidasi(): void
    {
        $pengurus = $this->pengguna('pengurus');
        $anggota = $this->anggota();
        $nonaktif = $this->anggota(['status' => 'nonaktif']);

        // Pengurus juga boleh mengajukan.
        $this->actingAs($pengurus)->get('/pinjaman/ajukan')->assertOk();

        $this->actingAs($pengurus)
            ->from('/pinjaman/ajukan')
            ->post('/pinjaman', [
                'member_id' => $anggota->id,
                'pokok' => '',
                'tenor_bulan' => 0,
                'jenis_bunga' => 'tidak-ada',
                'bunga_persen' => 150,
                'tanggal_pengajuan' => 'bukan-tanggal',
                'tujuan' => '',
            ])
            ->assertRedirect('/pinjaman/ajukan')
            ->assertSessionHasErrors(['pokok', 'tenor_bulan', 'jenis_bunga', 'bunga_persen', 'tanggal_pengajuan', 'tujuan']);

        // Anggota nonaktif ditolak.
        $this->actingAs($pengurus)
            ->from('/pinjaman/ajukan')
            ->post('/pinjaman', [
                'member_id' => $nonaktif->id,
                'pokok' => 1000000,
                'tenor_bulan' => 12,
                'jenis_bunga' => 'flat',
                'bunga_persen' => 12,
                'tanggal_pengajuan' => '2026-04-10',
                'tujuan' => 'Modal usaha',
            ])
            ->assertRedirect('/pinjaman/ajukan')
            ->assertSessionHasErrors('member_id');

        // Berkas agunan dengan tipe tidak dikenal ditolak.
        $this->actingAs($pengurus)
            ->from('/pinjaman/ajukan')
            ->post('/pinjaman', [
                'member_id' => $anggota->id,
                'pokok' => 1000000,
                'tenor_bulan' => 12,
                'jenis_bunga' => 'flat',
                'bunga_persen' => 12,
                'tanggal_pengajuan' => '2026-04-10',
                'tujuan' => 'Modal usaha',
                'agunan_file' => UploadedFile::fake()->create('agunan.exe', 10),
            ])
            ->assertRedirect('/pinjaman/ajukan')
            ->assertSessionHasErrors('agunan_file');

        $this->assertSame(0, Loan::count());
    }

    public function test_daftar_pinjaman_dengan_filter_dan_ringkasan(): void
    {
        Carbon::setTestNow('2026-06-20 10:00:00');
        $kasir = $this->pengguna('kasir');
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $pengawas = $this->pengguna('pengawas');
        $a1 = $this->anggota(['nama' => 'Siti Aminah']);
        $a2 = $this->anggota(['nama' => 'Joko Susilo']);
        $a3 = $this->anggota(['nama' => 'Dewi Lestari']);

        // 1) Berjalan: mulai 2026-03-15 (angsuran 1-3 sudah lewat tempo, belum dibayar).
        $berjalan = $this->layanan()->setujui(
            $this->layanan()->periksa($this->layanan()->ajukan([
                'member_id' => $a1->id, 'pokok' => 1200000, 'tenor_bulan' => 12,
                'jenis_bunga' => 'flat', 'bunga_persen' => 12,
                'tanggal_pengajuan' => '2026-03-01', 'tujuan' => 'Modal usaha',
            ], $kasir->id), $bendahara->id),
            '2026-03-15', $ketua->id
        );

        // 2) Diajukan.
        $this->layanan()->ajukan([
            'member_id' => $a2->id, 'pokok' => 2000000, 'tenor_bulan' => 12,
            'jenis_bunga' => 'flat', 'bunga_persen' => 12,
            'tanggal_pengajuan' => '2026-06-10', 'tujuan' => 'Renovasi rumah',
        ], $kasir->id);

        // 3) Ditolak.
        $ditolak = $this->layanan()->ajukan([
            'member_id' => $a3->id, 'pokok' => 9000000, 'tenor_bulan' => 12,
            'jenis_bunga' => 'flat', 'bunga_persen' => 12,
            'tanggal_pengajuan' => '2026-05-05', 'tujuan' => 'Membeli mobil',
        ], $kasir->id);
        $this->layanan()->periksa($ditolak, $bendahara->id);
        $this->layanan()->tolak($ditolak, 'Kemampuan angsuran belum memadai.', $ketua->id);

        $this->actingAs($pengawas)
            ->get('/pinjaman')
            ->assertOk()
            ->assertSee('Pinjaman')
            ->assertSee('Siti Aminah')
            ->assertSee('Joko Susilo')
            ->assertSee('Dewi Lestari')
            ->assertSee('Berjalan')
            ->assertSee('Ditolak')
            ->assertViewHas('ringkasan', function ($ringkasan) {
                return $ringkasan['pinjaman_berjalan'] === 1
                    && abs($ringkasan['sisa_pokok'] - 1200000) < 0.01
                    && abs($ringkasan['tunggakan'] - 336000) < 0.01
                    && $ringkasan['pengajuan_menunggu'] === 1
                    && abs($ringkasan['total_dicairkan'] - 1200000) < 0.01;
            });

        // Filter status.
        $this->actingAs($pengawas)
            ->get('/pinjaman?status=ditolak')
            ->assertOk()
            ->assertSee('Dewi Lestari')
            ->assertDontSee('Siti Aminah');

        // Filter anggota.
        $this->actingAs($pengawas)
            ->get('/pinjaman?anggota=Siti')
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Joko Susilo');

        // Filter tanggal pengajuan.
        $this->actingAs($pengawas)
            ->get('/pinjaman?tanggal_mulai=2026-06-01&tanggal_selesai=2026-06-30')
            ->assertOk()
            ->assertSee('Joko Susilo')
            ->assertDontSee('Dewi Lestari');

        // Pencarian nomor / tujuan.
        $this->actingAs($pengawas)
            ->get('/pinjaman?q=renovasi')
            ->assertOk()
            ->assertSee('Joko Susilo')
            ->assertDontSee('Siti Aminah');

        // Detail pinjaman.
        $this->actingAs($pengawas)
            ->get('/pinjaman/'.$berjalan->id)
            ->assertOk()
            ->assertSee($berjalan->nomor_pinjaman)
            ->assertSee('Jadwal Angsuran')
            ->assertSee('Riwayat Pembayaran')
            ->assertSee('Estimasi Pelunasan Dipercepat');
    }

    public function test_halaman_angsuran_dan_tunggakan_dengan_filter(): void
    {
        Carbon::setTestNow('2026-06-20 10:00:00');
        $kasir = $this->pengguna('kasir');
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $pengawas = $this->pengguna('pengawas');
        $anggota = $this->anggota(['nama' => 'Sri Wahyuni']);

        $pinjaman = $this->layanan()->setujui(
            $this->layanan()->periksa($this->layanan()->ajukan([
                'member_id' => $anggota->id, 'pokok' => 1200000, 'tenor_bulan' => 12,
                'jenis_bunga' => 'flat', 'bunga_persen' => 12,
                'tanggal_pengajuan' => '2026-05-01', 'tujuan' => 'Biaya panen',
            ], $kasir->id), $bendahara->id),
            '2026-05-15', $ketua->id
        );

        // Bayar angsuran 1 pada 2026-06-15 (jatuh tempo 2026-06-15) -> lunas.
        $this->layanan()->catatPembayaran($pinjaman, [
            'jenis' => 'angsuran', 'tanggal_bayar' => '2026-06-15', 'jumlah' => 112000,
        ], $kasir->id);

        // Angsuran 2 (jatuh tempo 2026-07-15) belum jatuh tempo; tidak ada yang terlambat.
        $this->actingAs($pengawas)
            ->get('/pinjaman/angsuran')
            ->assertOk()
            ->assertSee('Daftar Angsuran & Tunggakan')
            ->assertSee('Sri Wahyuni')
            ->assertSee('Lunas')
            ->assertSee('Belum Bayar')
            ->assertViewHas('ringkasan', fn ($r) => $r['terlambat'] === 0 && abs($r['tunggakan']) < 0.01);

        // Lewati jatuh tempo angsuran 2: 2026-08-20 -> 36 hari terlambat.
        Carbon::setTestNow('2026-08-20 10:00:00');

        $this->actingAs($pengawas)
            ->get('/pinjaman/angsuran?status=terlambat')
            ->assertOk()
            ->assertSee('Sri Wahyuni')
            ->assertSee('Terlambat')
            ->assertSee('Rp 112.000')
            ->assertSee('Rp 1.344')
            ->assertViewHas('ringkasan', function ($r) {
                // Angsuran ke-2 (36 hari terlambat: denda 1.344) dan ke-3 (5 hari: 186,67).
                return $r['terlambat'] === 2
                    && abs($r['tunggakan'] - 224000) < 0.01
                    && abs($r['denda'] - 1530.67) < 0.01
                    && abs($r['jatuh_tempo_bulan_ini'] - 112000) < 0.01;
            });

        // Filter status lunas hanya menampilkan angsuran 1.
        $this->actingAs($pengawas)
            ->get('/pinjaman/angsuran?status=lunas')
            ->assertOk()
            ->assertSee('Sri Wahyuni')
            ->assertSee('Lunas')
            ->assertViewHas('angsuran', fn ($daftar) => $daftar->total() === 1);

        // Filter tanggal jatuh tempo.
        $this->actingAs($pengawas)
            ->get('/pinjaman/angsuran?tanggal_mulai=2026-07-01&tanggal_selesai=2026-07-31')
            ->assertOk()
            ->assertSee('Sri Wahyuni')
            ->assertSee('15 Juli 2026')
            ->assertDontSee('15 Juni 2026');

        // Filter anggota dan pencarian nomor pinjaman.
        $this->actingAs($pengawas)
            ->get('/pinjaman/angsuran?anggota=Sri&q='.$pinjaman->nomor_pinjaman)
            ->assertOk()
            ->assertSee('Sri Wahyuni');

        $this->actingAs($pengawas)
            ->get('/pinjaman/angsuran?anggota=Tidak-Ada')
            ->assertOk()
            ->assertSee('Angsuran tidak ditemukan');

        $this->assertSame(12, LoanInstallment::where('loan_id', $pinjaman->id)->count());
    }

    public function test_halaman_kartu_pinjaman_siap_cetak(): void
    {
        Carbon::setTestNow('2026-06-20 10:00:00');
        $kasir = $this->pengguna('kasir');
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $pengawas = $this->pengguna('pengawas');
        $anggota = $this->anggota(['nama' => 'Slamet Widodo']);

        $pinjaman = $this->layanan()->setujui(
            $this->layanan()->periksa($this->layanan()->ajukan([
                'member_id' => $anggota->id, 'pokok' => 1200000, 'tenor_bulan' => 12,
                'jenis_bunga' => 'flat', 'bunga_persen' => 12,
                'tanggal_pengajuan' => '2026-03-01', 'tujuan' => 'Modal usaha',
                'agunan' => 'BPKB sepeda motor',
            ], $kasir->id), $bendahara->id),
            '2026-03-15', $ketua->id
        );

        $this->actingAs($pengawas)
            ->get('/pinjaman/'.$pinjaman->id.'/kartu')
            ->assertOk()
            ->assertSee('KARTU PINJAMAN')
            ->assertSee($pinjaman->nomor_pinjaman)
            ->assertSee('Slamet Widodo')
            ->assertSee('Koperasi Desa')
            ->assertSee('Rincian Jadwal Angsuran')
            ->assertSee('15 April 2026')
            ->assertSee('Rp 1.344.000')
            ->assertSee('BPKB sepeda motor')
            ->assertSee('Cetak / Simpan PDF');

        // Pinjaman yang belum disetujui tetap bisa dicetak kartunya tanpa jadwal.
        $diajukan = $this->layanan()->ajukan([
            'member_id' => $anggota->id, 'pokok' => 500000, 'tenor_bulan' => 6,
            'jenis_bunga' => 'flat', 'bunga_persen' => 12,
            'tanggal_pengajuan' => '2026-06-01', 'tujuan' => 'Biaya pengobatan',
        ], $kasir->id);

        $this->actingAs($pengawas)
            ->get('/pinjaman/'.$diajukan->id.'/kartu')
            ->assertOk()
            ->assertSee('KARTU PINJAMAN')
            ->assertSee('Jadwal angsuran belum tersedia');
    }

    public function test_dasbor_memakai_data_pinjaman_nyata(): void
    {
        Carbon::setTestNow('2026-06-20 10:00:00');
        $kasir = $this->pengguna('kasir');
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $anggota = $this->anggota(['nama' => 'Siti Aminah']);

        $pinjaman = $this->layanan()->setujui(
            $this->layanan()->periksa($this->layanan()->ajukan([
                'member_id' => $anggota->id, 'pokok' => 1200000, 'tenor_bulan' => 12,
                'jenis_bunga' => 'flat', 'bunga_persen' => 12,
                'tanggal_pengajuan' => '2026-04-01', 'tujuan' => 'Modal usaha',
            ], $kasir->id), $bendahara->id),
            '2026-04-15', $ketua->id
        );

        // Pengajuan yang ditolak tidak dihitung sebagai pinjaman disalurkan.
        $ditolak = $this->layanan()->ajukan([
            'member_id' => $anggota->id, 'pokok' => 5000000, 'tenor_bulan' => 12,
            'jenis_bunga' => 'flat', 'bunga_persen' => 12,
            'tanggal_pengajuan' => '2026-05-01', 'tujuan' => 'Mobil',
        ], $kasir->id);
        $this->layanan()->periksa($ditolak, $bendahara->id);
        $this->layanan()->tolak($ditolak, 'Belum memenuhi syarat.', $ketua->id);

        $respons = $this->actingAs($ketua)->get('/dasbor')->assertOk();

        $this->assertSame(1, $respons->viewData('pinjamanBerjalan'));
        $this->assertEqualsWithDelta(1200000, $respons->viewData('sisaPinjaman'), 0.01);
        $this->assertEqualsWithDelta(1200000, $respons->viewData('totalPinjaman'), 0.01);

        // Jatuh tempo 2026-05-15 dan 2026-06-15 sudah lewat: tunggakan 2 x 112.000 = 224.000.
        $this->assertEqualsWithDelta(224000, $respons->viewData('tunggakanPinjaman'), 0.01);
        $this->assertSame(0, $respons->viewData('pengajuanPinjaman'));
        $respons->assertSee('Tunggakan:');
        $respons->assertSee('Rp 224.000');
        $this->assertInstanceOf(Loan::class, $pinjaman);
    }
}
