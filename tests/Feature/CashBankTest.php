<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\BankReconciliation;
use App\Models\CashBankAccount;
use App\Models\CashTransfer;
use App\Models\Journal;
use App\Services\AccountingService;
use App\Services\CashBankService;
use Database\Seeders\CashBankSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashBankTest extends TestCase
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

    protected function kasMasuk(string $tanggal, float $jumlah, string $keterangan, ?Account $akun = null): Journal
    {
        $akuntansi = app(AccountingService::class);
        $user = $this->pengguna('bendahara');

        return $akuntansi->inputKas([
            'tanggal' => $tanggal,
            'jenis' => 'masuk',
            'akun_kas_id' => ($akun ?? $this->akun(AccountingService::KAS))->id,
            'akun_lawan_id' => $this->akun(AccountingService::PENDAPATAN_LAIN)->id,
            'jumlah' => $jumlah,
            'keterangan' => $keterangan,
        ], $user->id);
    }

    protected function kasKeluar(string $tanggal, float $jumlah, string $keterangan, ?Account $akun = null): Journal
    {
        $akuntansi = app(AccountingService::class);
        $user = $this->pengguna('bendahara');

        return $akuntansi->inputKas([
            'tanggal' => $tanggal,
            'jenis' => 'keluar',
            'akun_kas_id' => ($akun ?? $this->akun(AccountingService::KAS))->id,
            'akun_lawan_id' => $this->akun(AccountingService::BEBAN_ATK)->id,
            'jumlah' => $jumlah,
            'keterangan' => $keterangan,
        ], $user->id);
    }

    public function test_daftar_akun_menampilkan_akun_kas_dan_bisa_menyimpan_rekening(): void
    {
        $this->siapkanAkun();
        $bendahara = $this->pengguna('bendahara');
        $bank = $this->akun(AccountingService::BANK);

        $this->actingAs($bendahara)->get('/kas-bank/akun')->assertOk()
            ->assertSee('Kas')
            ->assertSee('Bank');

        $this->actingAs($bendahara)->put('/kas-bank/akun/'.$bank->id, [
            'tampil_di_menu' => '1',
            'bank' => 'Bank BRI',
            'nomor_rekening' => '3301-01-012345-53-7',
            'nama_pemilik' => 'Koperasi Desa Sukamaju Sejahtera',
        ])->assertRedirect(route('cashbank.accounts.index'))->assertSessionHas('status');

        $this->assertDatabaseHas('cash_bank_accounts', [
            'account_id' => $bank->id,
            'tampil_di_menu' => true,
            'bank' => 'Bank BRI',
            'nomor_rekening' => '3301-01-012345-53-7',
            'nama_pemilik' => 'Koperasi Desa Sukamaju Sejahtera',
        ]);

        // Akun yang disembunyikan tidak muncul di dropdown buku kas.
        $kas = $this->akun(AccountingService::KAS);
        $this->actingAs($bendahara)->put('/kas-bank/akun/'.$kas->id, [
            'tampil_di_menu' => '0',
        ])->assertRedirect(route('cashbank.accounts.index'));

        $this->assertDatabaseHas('cash_bank_accounts', ['account_id' => $kas->id, 'tampil_di_menu' => false]);
        $this->actingAs($bendahara)->get('/kas-bank/buku')->assertOk()->assertDontSee('1-1101 — Kas');
    }

    public function test_buku_kas_filter_saldo_berjalan_dan_pencarian_keterangan(): void
    {
        $this->siapkanAkun();
        $kas = $this->akun(AccountingService::KAS);
        $bendahara = $this->pengguna('bendahara');

        $this->kasMasuk('2026-05-31', 1000000, 'Saldo sebelum periode');
        $this->kasMasuk('2026-06-05', 500000, 'Pendapatan bunga Juni');
        $this->kasKeluar('2026-06-10', 200000, 'Beli ATK kantor');
        $this->kasMasuk('2026-07-01', 300000, 'Pendapatan Juli');

        $layanan = app(CashBankService::class);
        $data = $layanan->bukuKas($kas, '2026-06-01', '2026-06-30');
        $this->assertEqualsWithDelta(1000000, $data['saldo_awal'], 0.01);
        $this->assertEqualsWithDelta(500000, $data['total_debit'], 0.01);
        $this->assertEqualsWithDelta(200000, $data['total_kredit'], 0.01);
        $this->assertEqualsWithDelta(1300000, $data['saldo_akhir'], 0.01);
        $this->assertSame([1500000.0, 1300000.0], $data['baris']->pluck('saldo_berjalan')->map(fn ($v) => (float) $v)->all());

        $this->actingAs($bendahara)->get('/kas-bank/buku?akun_id='.$kas->id.'&dari=2026-06-01&sampai=2026-06-30')
            ->assertOk()
            ->assertSee('Buku Kas / Bank')
            ->assertSee('Pendapatan bunga Juni')
            ->assertSee('Beli ATK kantor')
            ->assertDontSee('Pendapatan Juli')
            ->assertSee('Rp 1.000.000')
            ->assertSee('Rp 1.300.000');

        $this->actingAs($bendahara)->get('/kas-bank/buku?akun_id='.$kas->id.'&dari=2026-06-01&sampai=2026-06-30&q=bunga')
            ->assertOk()
            ->assertSee('Pendapatan bunga Juni')
            ->assertDontSee('Beli ATK kantor');

        $this->actingAs($bendahara)->get('/kas-bank/buku/cetak?akun_id='.$kas->id.'&dari=2026-06-01&sampai=2026-06-30')
            ->assertOk()
            ->assertSee('BUKU KAS / BANK')
            ->assertSee('Bendahara')
            ->assertSee('Mengetahui, Ketua')
            ->assertSee('1-1101');
    }

    public function test_transfer_antar_kas_membuat_jurnal_seimbang_dan_ditolak_saat_tidak_valid(): void
    {
        $this->siapkanAkun();
        $kas = $this->akun(AccountingService::KAS);
        $bank = $this->akun(AccountingService::BANK);
        $bendahara = $this->pengguna('bendahara');

        $this->actingAs($bendahara)->get('/kas-bank/transfer/baru')->assertOk();

        $this->actingAs($bendahara)->post('/kas-bank/transfer', [
            'tanggal' => '2026-06-10',
            'dari_account_id' => $kas->id,
            'ke_account_id' => $bank->id,
            'jumlah' => 2000000,
            'keterangan' => 'Setoran kas ke bank',
        ])->assertRedirect()->assertSessionHas('status');

        $transfer = CashTransfer::firstOrFail();
        $this->assertSame('TRF-202606-0001', $transfer->nomor);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tambah_transfer_kas']);

        $jurnal = Journal::with('lines')->where('sumber', 'transfer_kas')->firstOrFail();
        $this->assertSame($transfer->nomor, $jurnal->referensi);
        $this->assertEqualsWithDelta(2000000, $jurnal->lines->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(2000000, $jurnal->lines->sum('kredit'), 0.01);

        $debit = $jurnal->lines->firstWhere('debit', '>', 0);
        $kredit = $jurnal->lines->firstWhere('kredit', '>', 0);
        $this->assertSame($bank->id, $debit->account_id);
        $this->assertSame($kas->id, $kredit->account_id);

        $this->assertDatabaseHas('journal_lines', ['journal_id' => $jurnal->id, 'account_id' => $bank->id, 'debit' => 2000000]);
        $this->assertDatabaseHas('journal_lines', ['journal_id' => $jurnal->id, 'account_id' => $kas->id, 'kredit' => 2000000]);

        $this->actingAs($bendahara)->get('/kas-bank/transfer/'.$transfer->id)->assertOk()->assertSee('TRF-202606-0001')->assertSee('Rp 2.000.000');
        $this->actingAs($bendahara)->get('/kas-bank/transfer/'.$transfer->id.'/cetak')->assertOk()
            ->assertSee('BUKTI TRANSFER ANTAR KAS / BANK')
            ->assertSee('TRF-202606-0001')
            ->assertSee('Dua juta rupiah');

        // Transfer ke akun yang sama ditolak.
        $this->actingAs($bendahara)->post('/kas-bank/transfer', [
            'tanggal' => '2026-06-11',
            'dari_account_id' => $kas->id,
            'ke_account_id' => $kas->id,
            'jumlah' => 100000,
        ])->assertSessionHasErrors('ke_account_id');

        // Jumlah 0 dan minus ditolak.
        foreach ([0, -50000] as $jumlah) {
            $this->actingAs($bendahara)->post('/kas-bank/transfer', [
                'tanggal' => '2026-06-11',
                'dari_account_id' => $kas->id,
                'ke_account_id' => $bank->id,
                'jumlah' => $jumlah,
            ])->assertSessionHasErrors('jumlah');
        }

        // Akun nonaktif ditolak.
        $bank->update(['is_active' => false]);
        $this->actingAs($bendahara)->post('/kas-bank/transfer', [
            'tanggal' => '2026-06-11',
            'dari_account_id' => $kas->id,
            'ke_account_id' => $bank->id,
            'jumlah' => 100000,
        ])->assertSessionHasErrors('ke_account_id');

        $this->assertSame(1, CashTransfer::count());
        $this->assertSame(1, Journal::where('sumber', 'transfer_kas')->count());
    }

    public function test_rekonsiliasi_menghitung_selisih_status_dan_riwayat(): void
    {
        $this->siapkanAkun();
        $bank = $this->akun(AccountingService::BANK);
        $bendahara = $this->pengguna('bendahara');
        $this->pengguna('kasir');

        $this->kasMasuk('2026-06-05', 5000000, 'Setoran anggota', $bank);

        $this->actingAs($bendahara)->get('/kas-bank/rekonsiliasi/baru')->assertOk();

        $this->actingAs($bendahara)->post('/kas-bank/rekonsiliasi', [
            'account_id' => $bank->id,
            'tanggal' => '2026-06-30',
            'tanggal_rekening_koran' => '2026-06-30',
            'saldo_buku' => 5000000,
            'saldo_bank' => 4750000,
            'catatan' => 'Biaya administrasi bank belum dicatat',
            'status' => 'draf',
        ])->assertRedirect(route('cashbank.reconciliations.index', ['account_id' => $bank->id]))
            ->assertSessionHas('status');

        $rek = BankReconciliation::firstOrFail();
        $this->assertSame('REK-202606-0001', $rek->nomor);
        $this->assertEqualsWithDelta(250000, (float) $rek->selisih, 0.01);
        $this->assertSame('draf', $rek->status);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tambah_rekonsiliasi']);

        // Saldo buku kosong dihitung dari saldo akun per tanggal rekonsiliasi.
        $this->actingAs($bendahara)->post('/kas-bank/rekonsiliasi', [
            'account_id' => $bank->id,
            'tanggal' => '2026-06-30',
            'saldo_bank' => 4500000,
            'status' => 'draf',
        ])->assertRedirect();

        $kedua = BankReconciliation::where('nomor', 'REK-202606-0002')->firstOrFail();
        $this->assertEqualsWithDelta(5000000, (float) $kedua->saldo_buku, 0.01);
        $this->assertEqualsWithDelta(500000, (float) $kedua->selisih, 0.01);

        // Ubah rekonsiliasi menghitung ulang selisih.
        $this->actingAs($bendahara)->put('/kas-bank/rekonsiliasi/'.$rek->id, [
            'account_id' => $bank->id,
            'tanggal' => '2026-06-30',
            'saldo_buku' => 5100000,
            'saldo_bank' => 4750000,
            'catatan' => 'Diperbarui',
        ])->assertRedirect()->assertSessionHas('status');
        $this->assertEqualsWithDelta(350000, (float) $rek->fresh()->selisih, 0.01);

        // Selesaikan rekonsiliasi.
        $this->actingAs($bendahara)->post('/kas-bank/rekonsiliasi/'.$rek->id.'/selesai')
            ->assertRedirect(route('cashbank.reconciliations.index', ['account_id' => $bank->id]));
        $rek->refresh();
        $this->assertSame('selesai', $rek->status);
        $this->assertNotNull($rek->diselesaikan_at);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'selesai_rekonsiliasi']);

        // Riwayat per akun dan filter status.
        $this->actingAs($bendahara)->get('/kas-bank/rekonsiliasi?account_id='.$bank->id)
            ->assertOk()
            ->assertSee('REK-202606-0001')
            ->assertSee('REK-202606-0002');

        $this->actingAs($bendahara)->get('/kas-bank/rekonsiliasi?account_id='.$bank->id.'&status=selesai')
            ->assertOk()
            ->assertSee('REK-202606-0001')
            ->assertDontSee('REK-202606-0002');

        $this->actingAs($bendahara)->get('/kas-bank/rekonsiliasi/'.$rek->id.'/cetak')
            ->assertOk()
            ->assertSee('LEMBAR REKONSILIASI BANK')
            ->assertSee($rek->nomor)
            ->assertSee('Rp 350.000')
            ->assertSee('Bendahara')
            ->assertSee('Mengetahui, Ketua');
    }

    public function test_laporan_arus_kas_bulanan_tahunan_dan_cetak(): void
    {
        $this->siapkanAkun();
        $kas = $this->akun(AccountingService::KAS);
        $bank = $this->akun(AccountingService::BANK);
        $bendahara = $this->pengguna('bendahara');

        $this->kasMasuk('2026-05-20', 1000000, 'Kas awal Mei');
        $this->kasMasuk('2026-06-05', 500000, 'Pendapatan bunga Juni');
        $this->kasKeluar('2026-06-10', 200000, 'Beli ATK Juni');
        $this->kasMasuk('2026-07-02', 400000, 'Pendapatan Juli');
        app(CashBankService::class)->buatTransfer([
            'tanggal' => '2026-06-15',
            'dari_account_id' => $kas->id,
            'ke_account_id' => $bank->id,
            'jumlah' => 300000,
            'keterangan' => 'Pindah kas ke bank',
        ], $bendahara->id);

        $data = app(CashBankService::class)->laporanArusKas('2026-06-01', '2026-06-30');
        $this->assertEqualsWithDelta(1000000, $data['kas_awal'], 0.01);
        $this->assertEqualsWithDelta(500000, $data['total_penerimaan'], 0.01);
        $this->assertEqualsWithDelta(200000, $data['total_pengeluaran'], 0.01);
        $this->assertEqualsWithDelta(1300000, $data['kas_akhir'], 0.01);
        $this->assertNotEmpty($data['kelompok_penerimaan']);
        $this->assertNotEmpty($data['kelompok_pengeluaran']);

        $this->actingAs($bendahara)->get('/kas-bank/arus-kas?periode=bulan&bulan=6&tahun=2026')
            ->assertOk()
            ->assertSee('Laporan Arus Kas')
            ->assertSee('Rp 1.000.000')
            ->assertSee('Rp 500.000')
            ->assertSee('Kas Masuk/Keluar');

        $this->actingAs($bendahara)->get('/kas-bank/arus-kas?periode=tahun&tahun=2026')
            ->assertOk()
            ->assertSee('Tahun 2026')
            ->assertSee('Rp 1.900.000');

        $this->actingAs($bendahara)->get('/kas-bank/arus-kas/cetak?periode=bulan&bulan=6&tahun=2026')
            ->assertOk()
            ->assertSee('LAPORAN ARUS KAS')
            ->assertSee('Bendahara')
            ->assertSee('Mengetahui, Ketua');
    }

    public function test_hak_akses_tiap_peran_dan_pengaturan(): void
    {
        $this->siapkanAkun();
        $kas = $this->akun(AccountingService::KAS);
        $bank = $this->akun(AccountingService::BANK);
        app(CashBankService::class)->pastikanPengaturan($bank)->update(['bank' => 'Bank BRI']);

        $superAdmin = $this->pengguna('super_admin');
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $pengurus = $this->pengguna('pengurus');
        $kasir = $this->pengguna('kasir');
        $pengawas = $this->pengguna('pengawas');

        foreach ([$superAdmin, $bendahara, $ketua, $pengurus, $pengawas] as $user) {
            $this->actingAs($user)->get('/kas-bank')->assertOk();
            $this->actingAs($user)->get('/kas-bank/buku')->assertOk();
            $this->actingAs($user)->get('/kas-bank/akun')->assertOk();
            $this->actingAs($user)->get('/kas-bank/buku/cetak')->assertOk();
            $this->actingAs($user)->get('/kas-bank/arus-kas')->assertOk();
            $this->actingAs($user)->get('/kas-bank/arus-kas/cetak')->assertOk();
        }

        // Bendahara dan super admin boleh kelola transfer, rekonsiliasi, dan akun.
        foreach ([$superAdmin, $bendahara] as $user) {
            $this->actingAs($user)->get('/kas-bank/transfer/baru')->assertOk();
            $this->actingAs($user)->get('/kas-bank/rekonsiliasi/baru')->assertOk();
            $this->actingAs($user)->put('/kas-bank/akun/'.$bank->id, ['tampil_di_menu' => '1', 'bank' => 'Bank BRI'])->assertRedirect();
        }

        // Ketua hanya lihat dan cetak.
        $this->actingAs($ketua)->get('/kas-bank/transfer/baru')->assertForbidden();
        $this->actingAs($ketua)->post('/kas-bank/transfer', [])->assertForbidden();
        $this->actingAs($ketua)->get('/kas-bank/rekonsiliasi/baru')->assertForbidden();
        $this->actingAs($ketua)->post('/kas-bank/rekonsiliasi', [])->assertForbidden();
        $this->actingAs($ketua)->put('/kas-bank/akun/'.$bank->id, [])->assertForbidden();
        $this->actingAs($ketua)->get('/kas-bank/transfer')->assertOk();
        $this->actingAs($ketua)->get('/kas-bank/rekonsiliasi')->assertOk();

        // Pengurus lihat buku kas tanpa kelola transfer/rekonsiliasi.
        $this->actingAs($pengurus)->get('/kas-bank/transfer/baru')->assertForbidden();
        $this->actingAs($pengurus)->post('/kas-bank/transfer', [])->assertForbidden();
        $this->actingAs($pengurus)->get('/kas-bank/rekonsiliasi/baru')->assertForbidden();
        $this->actingAs($pengurus)->post('/kas-bank/rekonsiliasi', [])->assertForbidden();
        $this->actingAs($pengurus)->put('/kas-bank/akun/'.$bank->id, [])->assertForbidden();

        // Kasir hanya lihat kas dan boleh mencatat transfer.
        $this->actingAs($kasir)->get('/kas-bank')->assertOk();
        $this->actingAs($kasir)->get('/kas-bank/buku')->assertOk()->assertSee('1-1101')->assertDontSee('1-1102');
        $this->actingAs($kasir)->get('/kas-bank/buku?akun_id='.$bank->id)->assertForbidden();
        $this->actingAs($kasir)->get('/kas-bank/transfer/baru')->assertOk();
        $this->actingAs($kasir)->post('/kas-bank/transfer', [
            'tanggal' => '2026-06-20',
            'dari_account_id' => $kas->id,
            'ke_account_id' => $bank->id,
            'jumlah' => 50000,
            'keterangan' => 'Transfer kas kecil',
        ])->assertRedirect()->assertSessionHas('status');
        $this->actingAs($kasir)->get('/kas-bank/rekonsiliasi/baru')->assertForbidden();
        $this->actingAs($kasir)->put('/kas-bank/akun/'.$bank->id, [])->assertForbidden();

        // Pengawas hanya lihat dan cetak.
        $this->actingAs($pengawas)->get('/kas-bank/transfer/baru')->assertForbidden();
        $this->actingAs($pengawas)->post('/kas-bank/transfer', [])->assertForbidden();
        $this->actingAs($pengawas)->get('/kas-bank/rekonsiliasi/baru')->assertForbidden();
        $this->actingAs($pengawas)->put('/kas-bank/akun/'.$bank->id, [])->assertForbidden();
        $this->actingAs($pengawas)->get('/kas-bank/transfer')->assertOk();
        $this->actingAs($pengawas)->get('/kas-bank/rekonsiliasi')->assertOk();

        // Pengaturan kas & bank hanya untuk pengelola pengaturan.
        $this->actingAs($pengawas)->get('/pengaturan/kas-bank')->assertForbidden();
        $this->actingAs($ketua)->get('/pengaturan/kas-bank')->assertOk();
        $this->actingAs($superAdmin)->get('/pengaturan/kas-bank')->assertOk()->assertSee('Pengaturan Kas & Bank');

        $this->actingAs($superAdmin)->put('/pengaturan/kas-bank', [
            'kas_akun_kas_default' => $kas->kode,
            'kas_akun_bank_default' => $bank->kode,
            'kas_format_nomor_transfer' => 'TRF-{tahun}{bulan}{tanggal}-{urut}',
            'kas_judul_buku' => 'BUKU KAS KOPERASI',
            'kas_judul_transfer' => 'BUKTI TRANSFER KOPERASI',
            'kas_judul_rekonsiliasi' => 'REKONSILIASI BANK KOPERASI',
            'kas_judul_arus_kas' => 'ARUS KAS KOPERASI',
            'kas_bendahara_nama' => 'Siti Aminah',
            'kas_ketua_nama' => 'H. Slamet Riyadi',
        ])->assertRedirect(route('settings.cashbank.index'))->assertSessionHas('status');

        $this->actingAs($superAdmin)->get('/kas-bank/buku/cetak')->assertOk()
            ->assertSee('BUKU KAS KOPERASI')
            ->assertSee('Siti Aminah')
            ->assertSee('H. Slamet Riyadi');

        $this->actingAs($bendahara)->post('/kas-bank/transfer', [
            'tanggal' => '2026-06-21',
            'dari_account_id' => $kas->id,
            'ke_account_id' => $bank->id,
            'jumlah' => 25000,
        ])->assertRedirect();
        $this->assertStringStartsWith('TRF-20260621-', CashTransfer::latest('id')->firstOrFail()->nomor);
    }

    public function test_seeder_kas_bank_menyiapkan_data_contoh(): void
    {
        $this->seed();
        $jumlahTransfer = CashTransfer::count();
        $jumlahRekonsiliasi = BankReconciliation::count();

        $this->assertGreaterThanOrEqual(1, $jumlahTransfer);
        $this->assertGreaterThanOrEqual(2, $jumlahRekonsiliasi);
        $this->assertGreaterThan(0, BankReconciliation::where('status', 'selesai')->count());
        $this->assertGreaterThan(0, BankReconciliation::where('status', 'draf')->count());

        $bank = Account::where('kode', AccountingService::BANK)->firstOrFail();
        $setting = CashBankAccount::where('account_id', $bank->id)->firstOrFail();
        $this->assertNotEmpty($setting->nomor_rekening);
        $this->assertNotEmpty($setting->nama_pemilik);

        $jurnal = Journal::with('lines')->where('sumber', 'transfer_kas')->firstOrFail();
        $this->assertEqualsWithDelta($jurnal->lines->sum('debit'), $jurnal->lines->sum('kredit'), 0.01);

        $buku = app(CashBankService::class)->bukuKas($bank, '2026-06-01', '2026-06-30');
        $this->assertNotEmpty($buku['baris']);

        // Seeder idempoten.
        $this->seed(CashBankSeeder::class);
        $this->assertSame($jumlahTransfer, CashTransfer::count());
        $this->assertSame($jumlahRekonsiliasi, BankReconciliation::count());
    }
}
