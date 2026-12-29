<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Journal;
use App\Models\ShuDistribution;
use App\Services\AccountingService;
use App\Services\SavingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountingTest extends TestCase
{
    use RefreshDatabase;

    protected function siapkanAkun(): void
    {
        foreach (AccountingService::baganAkunStandar() as $row) {
            Account::create([
                'kode' => $row['kode'],
                'nama' => $row['nama'],
                'jenis' => $row['jenis'],
                'saldo_normal' => $row['saldo_normal'],
                'is_kas' => (bool) ($row['is_kas'] ?? false),
                'is_active' => true,
                'keterangan' => $row['keterangan'] ?? null,
            ]);
        }
        app(AccountingService::class)->lupakanCache();
    }

    protected function akun(string $kode): Account
    {
        return Account::where('kode', $kode)->firstOrFail();
    }

    public function test_kasir_bisa_input_kas_dan_jurnal_otomatis_seimbang(): void
    {
        $this->siapkanAkun();
        $kasir = $this->pengguna('kasir');

        $this->actingAs($kasir)->get('/akuntansi/kas/baru')->assertOk();

        $this->actingAs($kasir)->post('/akuntansi/kas', [
            'tanggal' => '2024-03-10',
            'jenis' => 'masuk',
            'akun_kas_id' => $this->akun('1-1101')->id,
            'akun_lawan_id' => $this->akun('4-1201')->id,
            'jumlah' => 250000,
            'keterangan' => 'Pendapatan lain tunai',
        ])->assertRedirect(route('accounting.cashbook', ['dari' => '2024-03-10', 'sampai' => now()->toDateString()]))
            ->assertSessionHas('status');

        $jurnal = Journal::with('lines')->where('sumber', 'kas')->firstOrFail();
        $this->assertTrue(str_starts_with($jurnal->nomor, 'JRN-2024-'));
        $this->assertEqualsWithDelta(250000, $jurnal->lines->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(250000, $jurnal->lines->sum('kredit'), 0.01);

        $this->actingAs($kasir)->post('/akuntansi/kas', [
            'tanggal' => '2024-03-11',
            'jenis' => 'keluar',
            'akun_kas_id' => $this->akun('1-1101')->id,
            'akun_lawan_id' => $this->akun('5-1104')->id,
            'jumlah' => 50000,
            'keterangan' => 'Beli ATK',
        ])->assertRedirect();

        $this->actingAs($kasir)->get('/akuntansi/buku-kas')->assertOk()->assertSee('Buku Kas Harian');
        $this->actingAs($kasir)->get('/akuntansi/buku-kas/cetak?dari=2024-03-01&sampai=2024-03-31')->assertOk()->assertSee('BUKU KAS HARIAN');

        $this->actingAs($kasir)->get('/akuntansi')->assertOk()->assertSee('Rp 200.000');
        $this->actingAs($kasir)->get('/dasbor')->assertOk()->assertSee('Kas, Laba');
    }

    public function test_hak_akses_kasir_pengawas_dan_bendahara(): void
    {
        $this->siapkanAkun();
        $kasir = $this->pengguna('kasir');
        $pengawas = $this->pengguna('pengawas');
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');

        $this->actingAs($pengawas)->get('/akuntansi/jurnal/baru')->assertForbidden();
        $this->actingAs($pengawas)->get('/akuntansi/kas/baru')->assertForbidden();
        $this->actingAs($pengawas)->get('/akuntansi/tutup-buku')->assertForbidden();
        $this->actingAs($pengawas)->get('/akuntansi/buku-kas')->assertOk();

        $this->actingAs($kasir)->get('/akuntansi/jurnal/baru')->assertForbidden();
        $this->actingAs($kasir)->get('/akuntansi/tutup-buku')->assertForbidden();
        $this->actingAs($kasir)->get('/akuntansi/akun')->assertForbidden();
        $this->actingAs($kasir)->post('/akuntansi/shu/draf', ['tahun' => 2024])->assertForbidden();

        $this->actingAs($bendahara)->get('/akuntansi/jurnal/baru')->assertOk();
        $this->actingAs($bendahara)->get('/akuntansi/akun')->assertOk();
        $this->actingAs($bendahara)->get('/akuntansi/tutup-buku')->assertOk();
        $this->actingAs($bendahara)->get('/akuntansi/shu')->assertOk();
        $this->actingAs($ketua)->get('/akuntansi/shu')->assertOk();
    }

    public function test_jurnal_umum_manual_validasi_debit_kredit_dan_jurnal_balik(): void
    {
        $this->siapkanAkun();
        $bendahara = $this->pengguna('bendahara');

        $this->actingAs($bendahara)->get('/akuntansi/jurnal/baru')->assertOk();

        $this->actingAs($bendahara)->post('/akuntansi/jurnal', [
            'tanggal' => '2024-04-01',
            'keterangan' => 'Jurnal tidak seimbang',
            'baris' => [
                ['account_id' => $this->akun('5-1104')->id, 'debit' => 100000, 'kredit' => 0],
                ['account_id' => $this->akun('1-1101')->id, 'debit' => 0, 'kredit' => 90000],
            ],
        ])->assertSessionHasErrors('jurnal');

        $this->assertSame(0, Journal::count());

        $this->actingAs($bendahara)->post('/akuntansi/jurnal', [
            'tanggal' => '2024-04-01',
            'keterangan' => 'Pembelian ATK tunai',
            'baris' => [
                ['account_id' => $this->akun('5-1104')->id, 'debit' => 100000, 'kredit' => 0],
                ['account_id' => $this->akun('1-1101')->id, 'debit' => 0, 'kredit' => 100000],
            ],
        ])->assertRedirect()->assertSessionHas('status');

        $jurnal = Journal::with('lines')->where('sumber', 'manual')->firstOrFail();
        $this->assertEqualsWithDelta($jurnal->lines->sum('debit'), $jurnal->lines->sum('kredit'), 0.01);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'jurnal_manual']);

        $this->actingAs($bendahara)->get('/akuntansi/jurnal/'.$jurnal->id)->assertOk()->assertSee($jurnal->nomor);

        $this->actingAs($bendahara)->post('/akuntansi/jurnal/'.$jurnal->id.'/balik', ['alasan' => 'Salah catat beban'])
            ->assertRedirect()->assertSessionHas('status');

        $balik = Journal::where('jurnal_asal_id', $jurnal->id)->firstOrFail();
        $this->assertTrue(str_starts_with($balik->nomor, 'JRN-'));
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'jurnal_balik']);

        // Jurnal yang sudah dibalik tidak bisa dibalik lagi.
        $this->actingAs($bendahara)->post('/akuntansi/jurnal/'.$jurnal->id.'/balik', ['alasan' => 'Ulang balik'])
            ->assertSessionHasErrors('jurnal');
    }

    public function test_bagan_akun_dapat_ditambah_dan_diubah(): void
    {
        $this->siapkanAkun();
        $bendahara = $this->pengguna('bendahara');

        $this->actingAs($bendahara)->get('/akuntansi/akun')->assertOk()->assertSee('Bagan Akun');

        $this->actingAs($bendahara)->post('/akuntansi/akun', [
            'kode' => '5-1110',
            'nama' => 'Beban Kesehatan',
            'jenis' => 'beban',
            'saldo_normal' => 'debit',
            'is_active' => '1',
        ])->assertRedirect(route('accounting.accounts.index'));

        $akun = Account::where('kode', '5-1110')->firstOrFail();

        $this->actingAs($bendahara)->put('/akuntansi/akun/'.$akun->id, [
            'kode' => '5-1110',
            'nama' => 'Beban Kesehatan Anggota',
            'jenis' => 'beban',
            'saldo_normal' => 'debit',
            'is_active' => '1',
        ])->assertRedirect(route('accounting.accounts.index'));

        $this->assertSame('Beban Kesehatan Anggota', $akun->fresh()->nama);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tambah_akun']);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ubah_akun']);
    }

    public function test_jurnal_otomatis_simpanan_dan_penarikan_seimbang(): void
    {
        $this->siapkanAkun();
        $bendahara = $this->pengguna('bendahara');
        $anggota = $this->anggota();

        $layanan = app(SavingsService::class);
        $layanan->catat([
            'member_id' => $anggota->id,
            'jenis' => 'sukarela',
            'jumlah' => 300000,
            'tanggal' => '2024-05-01',
            'keterangan' => 'Setoran sukarela',
        ], $bendahara->id);
        $layanan->catat([
            'member_id' => $anggota->id,
            'jenis' => 'penarikan',
            'jumlah' => 100000,
            'tanggal' => '2024-05-10',
            'keterangan' => 'Penarikan sukarela',
        ], $bendahara->id);

        $jurnal = Journal::with('lines.account')->where('sumber', 'simpanan')->get();
        $this->assertCount(2, $jurnal);
        foreach ($jurnal as $j) {
            $this->assertEqualsWithDelta($j->lines->sum('debit'), $j->lines->sum('kredit'), 0.01);
        }

        $saldoKas = app(AccountingService::class)->saldoAkun($this->akun(AccountingService::KAS), '2024-05-31');
        $this->assertEqualsWithDelta(200000, $saldoKas, 0.01);
        $saldoSukarela = app(AccountingService::class)->saldoAkun($this->akun(AccountingService::SIMPANAN_SUKARELA), '2024-05-31');
        $this->assertEqualsWithDelta(200000, $saldoSukarela, 0.01);
    }

    public function test_laporan_keuangan_dan_cetak_berkop(): void
    {
        $this->siapkanAkun();
        $bendahara = $this->pengguna('bendahara');

        $this->actingAs($bendahara)->post('/akuntansi/jurnal', [
            'tanggal' => '2024-06-15',
            'keterangan' => 'Pendapatan bunga tunai',
            'baris' => [
                ['account_id' => $this->akun('1-1101')->id, 'debit' => 500000, 'kredit' => 0],
                ['account_id' => $this->akun('4-1101')->id, 'debit' => 0, 'kredit' => 500000],
            ],
        ])->assertRedirect();

        $this->actingAs($bendahara)->get('/akuntansi/laporan')->assertOk()->assertSee('Neraca Saldo');
        $this->actingAs($bendahara)->get('/akuntansi/laporan/laba-rugi?dari=2024-06-01&sampai=2024-06-30')->assertOk()->assertSee('Laporan Laba Rugi')->assertSee('Rp 500.000');

        foreach (['buku-besar', 'neraca-saldo', 'laba-rugi', 'neraca', 'perubahan-ekuitas'] as $jenis) {
            $query = $jenis === 'buku-besar' ? 'dari=2024-01-01&sampai=2024-12-31' : 'dari=2024-01-01&sampai=2024-12-31';
            $this->actingAs($bendahara)->get('/akuntansi/laporan/'.$jenis.'?'.$query)->assertOk();
            $this->actingAs($bendahara)->get('/akuntansi/laporan/'.$jenis.'/cetak?'.$query)->assertOk()->assertSee('Cetak / Simpan PDF');
        }

        $this->actingAs($bendahara)->get('/akuntansi/laporan/tidak-ada')->assertNotFound();
    }

    public function test_tutup_buku_mengunci_periode_dan_saldo_awal_hanya_sekali(): void
    {
        $this->siapkanAkun();
        $bendahara = $this->pengguna('bendahara');

        $this->actingAs($bendahara)->get('/akuntansi/tutup-buku')->assertOk()->assertSee('Tutup Buku');

        $this->actingAs($bendahara)->post('/akuntansi/saldo-awal', [
            'tanggal' => '2024-01-01',
            'saldo' => [
                ['account_id' => $this->akun('1-1101')->id, 'debit' => 5000000, 'kredit' => 0],
                ['account_id' => $this->akun('1-1102')->id, 'debit' => 10000000, 'kredit' => 0],
            ],
        ])->assertRedirect()->assertSessionHas('status');

        $awal = Journal::with('lines')->where('sumber', 'saldo_awal')->firstOrFail();
        $this->assertEqualsWithDelta(15000000, $awal->lines->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(15000000, $awal->lines->sum('kredit'), 0.01);

        // Saldo awal kedua kali ditolak.
        $this->actingAs($bendahara)->post('/akuntansi/saldo-awal', [
            'tanggal' => '2024-01-02',
            'saldo' => [
                ['account_id' => $this->akun('1-1101')->id, 'debit' => 1000, 'kredit' => 0],
            ],
        ])->assertSessionHasErrors('saldo');

        // Pendapatan 2024 lalu tutup buku 2024.
        $this->actingAs($bendahara)->post('/akuntansi/jurnal', [
            'tanggal' => '2024-12-20',
            'keterangan' => 'Pendapatan bunga Desember',
            'baris' => [
                ['account_id' => $this->akun('1-1101')->id, 'debit' => 200000, 'kredit' => 0],
                ['account_id' => $this->akun('4-1101')->id, 'debit' => 0, 'kredit' => 200000],
            ],
        ])->assertRedirect();

        $this->actingAs($bendahara)->post('/akuntansi/tutup-buku', [
            'tahun' => 2024,
            'tanggal_mulai' => '2024-01-01',
            'tanggal_selesai' => '2024-12-31',
            'catatan' => 'Penutupan 2024',
        ])->assertRedirect(route('accounting.closing.index'))->assertSessionHas('status');

        $this->assertDatabaseHas('period_closings', ['tahun' => 2024]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tutup_buku']);
        $penutup = Journal::with('lines')->where('sumber', 'penutup')->firstOrFail();
        $this->assertEqualsWithDelta($penutup->lines->sum('debit'), $penutup->lines->sum('kredit'), 0.01);

        // Transaksi baru di periode terkunci ditolak.
        $this->actingAs($bendahara)->post('/akuntansi/kas', [
            'tanggal' => '2024-12-28',
            'jenis' => 'masuk',
            'akun_kas_id' => $this->akun('1-1101')->id,
            'akun_lawan_id' => $this->akun('4-1201')->id,
            'jumlah' => 50000,
            'keterangan' => 'Coba isi periode terkunci',
        ])->assertSessionHasErrors('tanggal');

        // Percobaan tutup buku tahun yang sama ditolak.
        $this->actingAs($bendahara)->post('/akuntansi/tutup-buku', [
            'tahun' => 2024,
            'tanggal_mulai' => '2024-01-01',
            'tanggal_selesai' => '2024-12-31',
        ])->assertSessionHasErrors('tahun');
    }

    public function test_shu_dihitung_disimpan_ketua_memfinalisasi_dan_dicetak(): void
    {
        $this->siapkanAkun();
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $kasir = $this->pengguna('kasir');
        $a1 = $this->anggota(['nama' => 'Anggota Satu']);
        $a2 = $this->anggota(['nama' => 'Anggota Dua']);

        $this->actingAs($bendahara)->post('/akuntansi/jurnal', [
            'tanggal' => '2024-08-01',
            'keterangan' => 'Pendapatan bunga 2024',
            'baris' => [
                ['account_id' => $this->akun('1-1101')->id, 'debit' => 1000000, 'kredit' => 0],
                ['account_id' => $this->akun('4-1101')->id, 'debit' => 0, 'kredit' => 1000000],
            ],
        ])->assertRedirect();

        $layanan = app(SavingsService::class);
        $layanan->catat(['member_id' => $a1->id, 'jenis' => 'wajib', 'jumlah' => 120000, 'tanggal' => '2024-02-01'], $bendahara->id);
        $layanan->catat(['member_id' => $a2->id, 'jenis' => 'sukarela', 'jumlah' => 480000, 'tanggal' => '2024-03-01'], $bendahara->id);

        $this->actingAs($bendahara)->get('/akuntansi/shu?tahun=2024')->assertOk()->assertSee('Jasa Anggota');
        $this->actingAs($bendahara)->get('/akuntansi/shu/cetak?tahun=2024')->assertOk()->assertSee('LAPORAN PEMBAGIAN');

        $hasil = app(AccountingService::class)->hitungShu(2024, false);
        $this->assertEqualsWithDelta(1000000, $hasil['total_shu'], 0.01);
        $this->assertEqualsWithDelta(200000, $hasil['pool']['jasa_anggota'], 0.01);
        $this->assertEqualsWithDelta(200000, $hasil['pool']['jasa_modal'], 0.01);
        $this->assertEqualsWithDelta(100, array_sum($hasil['persen']), 0.01);

        $baris1 = collect($hasil['anggota'])->firstWhere('member_id', $a1->id);
        $baris2 = collect($hasil['anggota'])->firstWhere('member_id', $a2->id);
        $this->assertEqualsWithDelta(600000, $baris1['total_simpanan'] + $baris2['total_simpanan'], 0.01);
        // Jasa modal total 200.000 dibagi proporsional simpanan; jasa anggota proporsional partisipasi (sama-sama 100% dari setoran).
        $this->assertEqualsWithDelta(200000, $baris1['jasa_modal'] + $baris2['jasa_modal'], 0.01);
        $this->assertEqualsWithDelta(200000, $baris1['jasa_anggota'] + $baris2['jasa_anggota'], 0.01);
        $this->assertGreaterThan($baris1['jasa_modal'], $baris2['jasa_modal']);

        // Finalisasi harus oleh ketua; kasir ditolak.
        $this->actingAs($bendahara)->post('/akuntansi/shu/draf', ['tahun' => 2024])->assertRedirect()->assertSessionHas('status');
        $dist = ShuDistribution::where('tahun', 2024)->firstOrFail();
        $this->assertSame('draft', $dist->status);

        $this->actingAs($kasir)->post('/akuntansi/shu/'.$dist->id.'/finalisasi', [])->assertForbidden();
        $this->actingAs($bendahara)->post('/akuntansi/shu/'.$dist->id.'/finalisasi', [])->assertForbidden();

        $this->actingAs($ketua)->post('/akuntansi/shu/'.$dist->id.'/finalisasi', ['catatan' => 'Disetujui rapat'])
            ->assertRedirect()->assertSessionHas('status');

        $dist->refresh();
        $this->assertSame('final', $dist->status);
        $this->assertNotEmpty($dist->difinalisasi_at);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'hitung_shu']);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'finalisasi_shu']);

        // Setelah final tidak dapat dihitung ulang.
        $this->actingAs($bendahara)->post('/akuntansi/shu/draf', ['tahun' => 2024])->assertSessionHasErrors('shu');
    }
}
