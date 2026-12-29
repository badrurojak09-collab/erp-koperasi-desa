<?php

namespace Tests\Feature;

use App\Models\LoanPayment;
use App\Services\LoanService;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LoanPaymentTest extends TestCase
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

    /**
     * Pinjaman berjalan: pokok 1.200.000, tenor 12, bunga flat 12%/tahun, mulai 2026-01-15.
     * Angsuran ke-1 jatuh tempo 2026-02-15 (pokok 100.000, bunga 12.000, total 112.000).
     */
    protected function pinjamanBerjalan(?int $mulai = null): array
    {
        $kasir = $this->pengguna('kasir');
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $anggota = $this->anggota(['nama' => 'Siti Aminah']);

        $pinjaman = $this->layanan()->ajukan([
            'member_id' => $anggota->id,
            'pokok' => 1200000,
            'tenor_bulan' => 12,
            'jenis_bunga' => 'flat',
            'bunga_persen' => 12,
            'tanggal_pengajuan' => '2026-01-05',
            'tujuan' => 'Modal usaha',
        ], $kasir->id);
        $pinjaman = $this->layanan()->periksa($pinjaman, $bendahara->id);
        $pinjaman = $this->layanan()->setujui($pinjaman, '2026-01-15', $ketua->id);

        return [$pinjaman, $kasir, $bendahara, $ketua, $anggota];
    }

    public function test_pembayaran_angsuran_penuh_membuat_kwitansi_otomatis(): void
    {
        Carbon::setTestNow('2026-02-15 09:00:00');
        [$pinjaman, $kasir, $bendahara] = $this->pinjamanBerjalan();

        $this->actingAs($kasir)
            ->get('/pinjaman/'.$pinjaman->id.'/bayar')
            ->assertOk()
            ->assertSee('Catat Pembayaran Angsuran')
            ->assertSee($pinjaman->nomor_pinjaman)
            ->assertSee('Pelunasan dipercepat');

        $this->actingAs($kasir)
            ->post('/pinjaman/'.$pinjaman->id.'/bayar', [
                'jenis' => 'angsuran',
                'tanggal_bayar' => '2026-02-15',
                'jumlah' => 112000,
                'keterangan' => 'Bayar tunai',
            ])
            ->assertRedirect(route('loans.show', $pinjaman))
            ->assertSessionHas('pembayaran_terakhir');

        $bayar = LoanPayment::firstOrFail();
        $this->assertSame('BYR-2026-000001', $bayar->nomor_kwitansi);
        $this->assertSame('sah', $bayar->status);
        $this->assertSame('angsuran', $bayar->jenis);
        $this->assertEqualsWithDelta(112000, (float) $bayar->jumlah, 0.01);
        $this->assertEqualsWithDelta(100000, (float) $bayar->pokok_dibayar, 0.01);
        $this->assertEqualsWithDelta(12000, (float) $bayar->bunga_dibayar, 0.01);
        $this->assertEqualsWithDelta(0, (float) $bayar->denda_dibayar, 0.01);
        $this->assertSame($kasir->id, $bayar->created_by);
        $this->assertSame('Bayar tunai', $bayar->keterangan);

        $ins1 = $pinjaman->installments()->where('ke', 1)->firstOrFail();
        $this->assertSame('lunas', $ins1->status);
        $this->assertEqualsWithDelta(100000, (float) $ins1->pokok_dibayar, 0.01);
        $this->assertEqualsWithDelta(12000, (float) $ins1->bunga_dibayar, 0.01);

        $pinjaman->refresh();
        $this->assertEqualsWithDelta(1100000, (float) $pinjaman->sisa_pokok, 0.01);
        $this->assertSame('berjalan', $pinjaman->status);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'catat_pembayaran', 'user_id' => $kasir->id]);

        // Kwitansi bisa dicetak.
        $this->actingAs($bendahara)
            ->get('/pinjaman/pembayaran/'.$bayar->id.'/kwitansi')
            ->assertOk()
            ->assertSee('KWITANSI PEMBAYARAN PINJAMAN')
            ->assertSee('BYR-2026-000001')
            ->assertSee('Siti Aminah')
            ->assertSee($pinjaman->nomor_pinjaman)
            ->assertSee('Rp 112.000')
            ->assertSee('Seratus dua belas ribu rupiah')
            ->assertSee('Rp 1.100.000')
            ->assertSee('Cetak / Simpan PDF');

        // Halaman detail menampilkan riwayat pembayaran.
        $this->actingAs($kasir)
            ->get('/pinjaman/'.$pinjaman->id)
            ->assertOk()
            ->assertSee('BYR-2026-000001')
            ->assertSee('Kwitansi');

        // Pembayaran berikutnya mendapat nomor urut berikutnya.
        Carbon::setTestNow('2026-03-15 09:00:00');
        $this->actingAs($kasir)
            ->post('/pinjaman/'.$pinjaman->id.'/bayar', [
                'jenis' => 'angsuran',
                'tanggal_bayar' => '2026-03-15',
                'jumlah' => 112000,
            ])
            ->assertRedirect(route('loans.show', $pinjaman));
        $this->assertDatabaseHas('loan_payments', ['nomor_kwitansi' => 'BYR-2026-000002', 'jenis' => 'angsuran']);
        $this->assertEqualsWithDelta(1000000, (float) $pinjaman->fresh()->sisa_pokok, 0.01);
    }

    public function test_pembayaran_sebagian_dialokasikan_bunga_lalu_pokok(): void
    {
        Carbon::setTestNow('2026-02-15 09:00:00');
        [$pinjaman, $kasir] = $this->pinjamanBerjalan();

        $this->actingAs($kasir)
            ->post('/pinjaman/'.$pinjaman->id.'/bayar', [
                'jenis' => 'angsuran',
                'tanggal_bayar' => '2026-02-15',
                'jumlah' => 50000,
            ])
            ->assertRedirect(route('loans.show', $pinjaman));

        $bayar = LoanPayment::firstOrFail();
        $this->assertEqualsWithDelta(50000, (float) $bayar->jumlah, 0.01);
        $this->assertEqualsWithDelta(12000, (float) $bayar->bunga_dibayar, 0.01);
        $this->assertEqualsWithDelta(38000, (float) $bayar->pokok_dibayar, 0.01);

        $ins1 = $pinjaman->installments()->where('ke', 1)->firstOrFail();
        $this->assertSame('belum', $ins1->status);
        $this->assertEqualsWithDelta(38000, (float) $ins1->pokok_dibayar, 0.01);
        $this->assertEqualsWithDelta(12000, (float) $ins1->bunga_dibayar, 0.01);

        $pinjaman->refresh();
        $this->assertSame('berjalan', $pinjaman->status);
        $this->assertEqualsWithDelta(1162000, (float) $pinjaman->sisa_pokok, 0.01);

        // Bayar sisa angsuran 1 sebesar 62.000 -> angsuran 1 lunas.
        $this->actingAs($kasir)
            ->post('/pinjaman/'.$pinjaman->id.'/bayar', [
                'jenis' => 'angsuran',
                'tanggal_bayar' => '2026-02-15',
                'jumlah' => 62000,
            ])
            ->assertRedirect(route('loans.show', $pinjaman));

        $ins1->refresh();
        $this->assertSame('lunas', $ins1->status);
        $this->assertEqualsWithDelta(100000, (float) $ins1->pokok_dibayar, 0.01);
        $this->assertEqualsWithDelta(12000, (float) $ins1->bunga_dibayar, 0.01);
        $this->assertEqualsWithDelta(1100000, (float) $pinjaman->fresh()->sisa_pokok, 0.01);
    }

    public function test_denda_persen_otomatis_per_hari_dan_bisa_dilunasi(): void
    {
        Carbon::setTestNow('2026-02-20 09:00:00');
        [$pinjaman, $kasir, $bendahara] = $this->pinjamanBerjalan();

        $this->assertSame('persen', Pengaturan::get('denda_keterlambatan_tipe'));
        $this->assertEqualsWithDelta(1, Pengaturan::angka('denda_keterlambatan_persen'), 0.001);

        // Terlambat 5 hari: denda = 1% x 112.000 x 5/30 = 186,67.
        $layanan = $this->layanan();
        $ins1 = $pinjaman->installments()->where('ke', 1)->firstOrFail();
        $this->assertEqualsWithDelta(186.67, $layanan->dendaBerjalan($ins1, '2026-02-20'), 0.01);
        $this->assertSame(5, $layanan->hariTerlambat($ins1->tanggal_jatuh_tempo, '2026-02-20'));

        $this->actingAs($bendahara)
            ->get('/pinjaman/'.$pinjaman->id.'/bayar')
            ->assertOk()
            ->assertSee('Denda Belum Dibayar')
            ->assertSee(rupiah(186.67));

        // Bayar 112.000: denda 186,67 dilunasi dulu, sisa 111.813,33 untuk bunga 12.000 + pokok 99.813,33.
        $this->actingAs($kasir)
            ->post('/pinjaman/'.$pinjaman->id.'/bayar', [
                'jenis' => 'angsuran',
                'tanggal_bayar' => '2026-02-20',
                'jumlah' => 112000,
            ])
            ->assertRedirect(route('loans.show', $pinjaman));

        $bayar = LoanPayment::firstOrFail();
        $this->assertEqualsWithDelta(186.67, (float) $bayar->denda_dibayar, 0.01);
        $this->assertEqualsWithDelta(12000, (float) $bayar->bunga_dibayar, 0.01);
        $this->assertEqualsWithDelta(99813.33, (float) $bayar->pokok_dibayar, 0.01);

        $ins1->refresh();
        $this->assertSame('terlambat', $ins1->status, 'Pokok belum lunas karena denda memotong pembayaran.');
        $this->assertEqualsWithDelta(186.67, (float) $ins1->denda, 0.01);
        $this->assertEqualsWithDelta(186.67, (float) $ins1->denda_dibayar, 0.01);
        $this->assertEqualsWithDelta(186.67, (float) $ins1->sisaPokokBunga(), 0.01);

        // Cicil sisa pokok 186,67 pada tanggal yang sama -> angsuran 1 lunas, denda tetap 186,67.
        $this->actingAs($kasir)
            ->post('/pinjaman/'.$pinjaman->id.'/bayar', [
                'jenis' => 'angsuran',
                'tanggal_bayar' => '2026-02-20',
                'jumlah' => 186.67,
            ])
            ->assertRedirect(route('loans.show', $pinjaman));

        $ins1->refresh();
        $this->assertSame('lunas', $ins1->status);
        $this->assertEqualsWithDelta(100000, (float) $ins1->pokok_dibayar, 0.01);
        $this->assertEqualsWithDelta(186.67, (float) $ins1->denda, 0.01, 'Denda dibekukan saat angsuran lunas.');
        $this->assertEqualsWithDelta(186.67, (float) $ins1->denda_dibayar, 0.01);
        $this->assertEqualsWithDelta(0, (float) $this->layanan()->dendaOutstanding($ins1, '2026-03-20'), 0.01);
        $this->assertEqualsWithDelta(1100000, (float) $pinjaman->fresh()->sisa_pokok, 0.01);
    }

    public function test_denda_nominal_per_hari_dari_pengaturan(): void
    {
        Carbon::setTestNow('2026-03-18 09:00:00');
        [$pinjaman, $kasir] = $this->pinjamanBerjalan();

        Pengaturan::set('denda_keterlambatan_tipe', 'nominal');
        Pengaturan::set('denda_keterlambatan_nominal', '2000');

        // Angsuran 1 sudah dibayar lunas pada 2026-02-15.
        $this->actingAs($kasir)->post('/pinjaman/'.$pinjaman->id.'/bayar', [
            'jenis' => 'angsuran', 'tanggal_bayar' => '2026-02-15', 'jumlah' => 112000,
        ])->assertRedirect(route('loans.show', $pinjaman));

        // Angsuran 2 jatuh tempo 2026-03-15, dibayar 2026-03-18 -> terlambat 3 hari -> denda 6.000.
        $ins2 = $pinjaman->installments()->where('ke', 2)->firstOrFail();
        $this->assertEqualsWithDelta(6000, $this->layanan()->dendaBerjalan($ins2, '2026-03-18'), 0.01);

        // Bayar denda saja 6.000 -> denda_dibayar 6.000, pokok/bunga belum berubah.
        $this->actingAs($kasir)->post('/pinjaman/'.$pinjaman->id.'/bayar', [
            'jenis' => 'angsuran', 'tanggal_bayar' => '2026-03-18', 'jumlah' => 6000,
        ])->assertRedirect(route('loans.show', $pinjaman));

        $ins2->refresh();
        $this->assertEqualsWithDelta(6000, (float) $ins2->denda_dibayar, 0.01);
        $this->assertEqualsWithDelta(0, (float) $ins2->pokok_dibayar, 0.01);
        $this->assertEqualsWithDelta(0, (float) $ins2->bunga_dibayar, 0.01);
        $this->assertSame('terlambat', $ins2->status);

        // Lalu bayar angsuran penuh 112.000 -> lunas.
        $this->actingAs($kasir)->post('/pinjaman/'.$pinjaman->id.'/bayar', [
            'jenis' => 'angsuran', 'tanggal_bayar' => '2026-03-18', 'jumlah' => 112000,
        ])->assertRedirect(route('loans.show', $pinjaman));

        $ins2->refresh();
        $this->assertSame('lunas', $ins2->status);
        $this->assertEqualsWithDelta(6000, (float) $ins2->denda, 0.01);
        $this->assertEqualsWithDelta(6000, (float) $ins2->denda_dibayar, 0.01);
        $this->assertSame('BYR-2026-000001', LoanPayment::oldest('id')->firstOrFail()->nomor_kwitansi);
    }

    public function test_pelunasan_dipercepat_menandai_lunas_dan_tidak_bisa_dibayar_lagi(): void
    {
        Carbon::setTestNow('2026-02-15 09:00:00');
        [$pinjaman, $kasir, $bendahara] = $this->pinjamanBerjalan();

        // Bayar angsuran 1 pada 2026-02-15.
        $this->actingAs($kasir)->post('/pinjaman/'.$pinjaman->id.'/bayar', [
            'jenis' => 'angsuran', 'tanggal_bayar' => '2026-02-15', 'jumlah' => 112000,
        ])->assertRedirect(route('loans.show', $pinjaman));

        // 2026-03-15: 28 hari sejak 2026-02-15, sisa pokok 1.100.000.
        // Bunga berjalan = 1.100.000 x 1% x 28/30 = 10.266,67. Tanpa denda.
        Carbon::setTestNow('2026-03-15 09:00:00');
        $hit = $this->layanan()->hitungPelunasan($pinjaman->fresh(), '2026-03-15');
        $this->assertEqualsWithDelta(1100000, $hit['sisa_pokok'], 0.01);
        $this->assertEqualsWithDelta(10266.67, $hit['bunga_berjalan'], 0.01);
        $this->assertEqualsWithDelta(0, $hit['denda'], 0.01);
        $this->assertEqualsWithDelta(1110266.67, $hit['total'], 0.01);
        $this->assertSame(28, $hit['hari']);

        $this->actingAs($bendahara)
            ->get('/pinjaman/'.$pinjaman->id.'/bayar')
            ->assertOk()
            ->assertSee(rupiah(1110266.67));

        // Pelunasan: jumlah dihitung otomatis bila dikosongkan.
        $this->actingAs($kasir)
            ->post('/pinjaman/'.$pinjaman->id.'/bayar', [
                'jenis' => 'pelunasan',
                'tanggal_bayar' => '2026-03-15',
                'keterangan' => 'Lunas dipercepat',
            ])
            ->assertRedirect(route('loans.show', $pinjaman));

        $bayar = LoanPayment::where('jenis', 'pelunasan')->firstOrFail();
        $this->assertSame('BYR-2026-000002', $bayar->nomor_kwitansi);
        $this->assertEqualsWithDelta(1110266.67, (float) $bayar->jumlah, 0.01);
        $this->assertEqualsWithDelta(1100000, (float) $bayar->pokok_dibayar, 0.01);
        $this->assertEqualsWithDelta(10266.67, (float) $bayar->bunga_dibayar, 0.01);
        $this->assertSame(28, $bayar->rincian['hari_bunga']);

        $pinjaman->refresh();
        $this->assertSame('lunas', $pinjaman->status);
        $this->assertEqualsWithDelta(0, (float) $pinjaman->sisa_pokok, 0.01);
        $this->assertSame(12, $pinjaman->installments()->where('status', 'lunas')->count());
        $this->assertEqualsWithDelta(1200000, (float) $pinjaman->installments()->sum('pokok_dibayar'), 0.01);

        // Kwitansi pelunasan.
        $this->actingAs($kasir)
            ->get('/pinjaman/pembayaran/'.$bayar->id.'/kwitansi')
            ->assertOk()
            ->assertSee('Pelunasan Dipercepat')
            ->assertSee(rupiah($bayar->jumlah))
            ->assertSee('Lunas');

        // Pinjaman lunas tidak bisa dibayar lagi.
        $this->actingAs($kasir)->get('/pinjaman/'.$pinjaman->id.'/bayar')->assertRedirect(route('loans.show', $pinjaman));
        $this->actingAs($kasir)
            ->from('/pinjaman/'.$pinjaman->id)
            ->post('/pinjaman/'.$pinjaman->id.'/bayar', [
                'jenis' => 'angsuran', 'tanggal_bayar' => '2026-03-16', 'jumlah' => 1000,
            ])
            ->assertRedirect('/pinjaman/'.$pinjaman->id)
            ->assertSessionHasErrors('umum');
        $this->assertSame(2, LoanPayment::count());
    }

    public function test_lebih_bayar_ditolak_baik_angsuran_maupun_pelunasan(): void
    {
        Carbon::setTestNow('2026-02-15 09:00:00');
        [$pinjaman, $kasir] = $this->pinjamanBerjalan();

        // Total kewajiban = 1.344.000, bayar 2.000.000 ditolak.
        $this->actingAs($kasir)
            ->from('/pinjaman/'.$pinjaman->id.'/bayar')
            ->post('/pinjaman/'.$pinjaman->id.'/bayar', [
                'jenis' => 'angsuran', 'tanggal_bayar' => '2026-02-15', 'jumlah' => 2000000,
            ])
            ->assertRedirect('/pinjaman/'.$pinjaman->id.'/bayar')
            ->assertSessionHasErrors('jumlah');

        // Pelunasan dengan jumlah berlebih juga ditolak.
        $this->actingAs($kasir)
            ->from('/pinjaman/'.$pinjaman->id.'/bayar')
            ->post('/pinjaman/'.$pinjaman->id.'/bayar', [
                'jenis' => 'pelunasan', 'tanggal_bayar' => '2026-02-15', 'jumlah' => 1300000,
            ])
            ->assertRedirect('/pinjaman/'.$pinjaman->id.'/bayar')
            ->assertSessionHasErrors('jumlah');

        // Pelunasan dengan jumlah kurang juga ditolak.
        $this->actingAs($kasir)
            ->from('/pinjaman/'.$pinjaman->id.'/bayar')
            ->post('/pinjaman/'.$pinjaman->id.'/bayar', [
                'jenis' => 'pelunasan', 'tanggal_bayar' => '2026-02-15', 'jumlah' => 1000000,
            ])
            ->assertRedirect('/pinjaman/'.$pinjaman->id.'/bayar')
            ->assertSessionHasErrors('jumlah');

        // Input tidak valid.
        $this->actingAs($kasir)
            ->from('/pinjaman/'.$pinjaman->id.'/bayar')
            ->post('/pinjaman/'.$pinjaman->id.'/bayar', [
                'jenis' => 'angsuran', 'tanggal_bayar' => '2026-02-15', 'jumlah' => 0,
            ])
            ->assertRedirect('/pinjaman/'.$pinjaman->id.'/bayar')
            ->assertSessionHasErrors('jumlah');

        $this->assertSame(0, LoanPayment::count());
        $pinjaman->refresh();
        $this->assertSame('berjalan', $pinjaman->status);
        $this->assertEqualsWithDelta(1200000, (float) $pinjaman->sisa_pokok, 0.01);
        $this->assertEqualsWithDelta(0, (float) $pinjaman->installments()->sum('pokok_dibayar'), 0.01, 'Tidak ada alokasi saat pembayaran ditolak.');
        $this->assertEqualsWithDelta(0, (float) $pinjaman->installments()->sum('bunga_dibayar'), 0.01);
        $this->assertEqualsWithDelta(0, (float) $pinjaman->installments()->sum('denda_dibayar'), 0.01);
    }

    public function test_koreksi_pembatalan_oleh_bendahara_mengembalikan_angsuran_dan_tercatat_di_log(): void
    {
        Carbon::setTestNow('2026-02-15 09:00:00');
        [$pinjaman, $kasir, $bendahara, $ketua] = $this->pinjamanBerjalan();

        $this->actingAs($kasir)->post('/pinjaman/'.$pinjaman->id.'/bayar', [
            'jenis' => 'angsuran', 'tanggal_bayar' => '2026-02-15', 'jumlah' => 112000,
        ])->assertRedirect(route('loans.show', $pinjaman));

        $bayar = LoanPayment::firstOrFail();
        $this->assertEqualsWithDelta(1100000, (float) $pinjaman->fresh()->sisa_pokok, 0.01);

        // Kasir, ketua, pengawas tidak boleh membatalkan.
        $this->actingAs($kasir)->post('/pinjaman/pembayaran/'.$bayar->id.'/batalkan', ['alasan' => 'Salah catat'])->assertForbidden();
        $this->actingAs($ketua)->post('/pinjaman/pembayaran/'.$bayar->id.'/batalkan', ['alasan' => 'Salah catat'])->assertForbidden();
        $this->actingAs($this->pengguna('pengawas'))->post('/pinjaman/pembayaran/'.$bayar->id.'/batalkan', ['alasan' => 'Salah catat'])->assertForbidden();

        // Alasan wajib diisi.
        $this->actingAs($bendahara)
            ->from('/pinjaman/'.$pinjaman->id)
            ->post('/pinjaman/pembayaran/'.$bayar->id.'/batalkan', ['alasan' => ''])
            ->assertRedirect('/pinjaman/'.$pinjaman->id)
            ->assertSessionHasErrors('alasan');
        $this->assertSame('sah', $bayar->fresh()->status);

        $this->actingAs($bendahara)
            ->post('/pinjaman/pembayaran/'.$bayar->id.'/batalkan', ['alasan' => 'Salah anggota tercatat'])
            ->assertRedirect(route('loans.show', $pinjaman));

        $bayar->refresh();
        $this->assertSame('dibatalkan', $bayar->status);
        $this->assertSame('Salah anggota tercatat', $bayar->alasan_pembatalan);
        $this->assertSame($bendahara->id, $bayar->dibatalkan_oleh);
        $this->assertNotNull($bayar->dibatalkan_at);
        $this->assertSame(1, LoanPayment::count(), 'Riwayat pembayaran tidak dihapus.');
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'batalkan_pembayaran', 'user_id' => $bendahara->id]);

        // Alokasi angsuran dikembalikan dan pinjaman kembali ke sisa pokok awal.
        $ins1 = $pinjaman->installments()->where('ke', 1)->firstOrFail();
        $this->assertSame('belum', $ins1->status);
        $this->assertEqualsWithDelta(0, (float) $ins1->pokok_dibayar, 0.01);
        $this->assertEqualsWithDelta(0, (float) $ins1->bunga_dibayar, 0.01);

        $pinjaman->refresh();
        $this->assertSame('berjalan', $pinjaman->status);
        $this->assertEqualsWithDelta(1200000, (float) $pinjaman->sisa_pokok, 0.01);

        // Tidak bisa dibatalkan dua kali.
        $this->actingAs($bendahara)
            ->from('/pinjaman/'.$pinjaman->id)
            ->post('/pinjaman/pembayaran/'.$bayar->id.'/batalkan', ['alasan' => 'Dibatalkan lagi'])
            ->assertRedirect('/pinjaman/'.$pinjaman->id)
            ->assertSessionHasErrors('umum');

        // Halaman detail dan kwitansi menandai pembayaran dibatalkan.
        $this->actingAs($bendahara)
            ->get('/pinjaman/'.$pinjaman->id)
            ->assertOk()
            ->assertSee('BYR-2026-000001')
            ->assertSee('Dibatalkan')
            ->assertSee('Salah anggota tercatat');

        $this->actingAs($bendahara)
            ->get('/pinjaman/pembayaran/'.$bayar->id.'/kwitansi')
            ->assertOk()
            ->assertSee('DIBATALKAN')
            ->assertSee('Salah anggota tercatat')
            ->assertSee('tidak dihitung dalam pembayaran pinjaman');
    }

    public function test_pembatalan_pelunasan_mengembalikan_status_berjalan_dan_bisa_dibayar_lagi(): void
    {
        Carbon::setTestNow('2026-02-15 09:00:00');
        [$pinjaman, $kasir, $bendahara] = $this->pinjamanBerjalan();
        $admin = $this->pengguna('super_admin');

        $this->actingAs($kasir)->post('/pinjaman/'.$pinjaman->id.'/bayar', [
            'jenis' => 'angsuran', 'tanggal_bayar' => '2026-02-15', 'jumlah' => 112000,
        ])->assertRedirect(route('loans.show', $pinjaman));

        Carbon::setTestNow('2026-03-15 09:00:00');
        $this->actingAs($kasir)->post('/pinjaman/'.$pinjaman->id.'/bayar', [
            'jenis' => 'pelunasan', 'tanggal_bayar' => '2026-03-15',
        ])->assertRedirect(route('loans.show', $pinjaman));

        $this->assertSame('lunas', $pinjaman->fresh()->status);
        $pelunasan = LoanPayment::where('jenis', 'pelunasan')->firstOrFail();

        $this->actingAs($admin)
            ->post('/pinjaman/pembayaran/'.$pelunasan->id.'/batalkan', ['alasan' => 'Pelunasan salah catat'])
            ->assertRedirect(route('loans.show', $pinjaman));

        $pelunasan->refresh();
        $this->assertSame('dibatalkan', $pelunasan->status);

        $pinjaman->refresh();
        $this->assertSame('berjalan', $pinjaman->status);
        $this->assertEqualsWithDelta(1100000, (float) $pinjaman->sisa_pokok, 0.01);

        // Angsuran 1 tetap lunas, angsuran 2 kembali belum lunas.
        $ins1 = $pinjaman->installments()->where('ke', 1)->firstOrFail();
        $ins2 = $pinjaman->installments()->where('ke', 2)->firstOrFail();
        $this->assertSame('lunas', $ins1->status);
        $this->assertEqualsWithDelta(100000, (float) $ins1->pokok_dibayar, 0.01);
        $this->assertSame('belum', $ins2->status);
        $this->assertSame('belum', $this->layanan()->statusEfektif($ins2), 'Jatuh tempo angsuran ke-2 adalah hari ini.');
        $this->assertEqualsWithDelta(0, (float) $ins2->pokok_dibayar, 0.01);
        $this->assertEqualsWithDelta(0, (float) $ins2->bunga_dibayar, 0.01);
        $this->assertEqualsWithDelta(0, (float) $ins2->denda_dibayar, 0.01);

        // Pembayaran angsuran kembali bisa dilakukan.
        $this->actingAs($kasir)
            ->post('/pinjaman/'.$pinjaman->id.'/bayar', [
                'jenis' => 'angsuran', 'tanggal_bayar' => '2026-03-15', 'jumlah' => 112000,
            ])
            ->assertRedirect(route('loans.show', $pinjaman));
        $this->assertSame(3, LoanPayment::count());
        $this->assertEqualsWithDelta(1000000, (float) $pinjaman->fresh()->sisa_pokok, 0.01);
    }
}
