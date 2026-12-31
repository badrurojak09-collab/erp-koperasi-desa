<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\Loan;
use App\Models\LoanDisbursement;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\User;
use App\Services\LoanService;
use Database\Seeders\AccountingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PencairanTest extends TestCase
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
            'anggota' => $this->anggota(['nama' => 'Bambang Pencairan']),
        ];
    }

    protected function ajukanDiperiksa(array $s): Loan
    {
        $layanan = app(LoanService::class);
        $pinjaman = $layanan->ajukan([
            'member_id' => $s['anggota']->id, 'pokok' => 1200000, 'tenor_bulan' => 12,
            'jenis_bunga' => 'flat', 'bunga_persen' => 12,
            'tanggal_pengajuan' => '2026-03-01', 'tujuan' => 'Modal usaha',
        ], $s['kasir']->id);
        $layanan->periksa($pinjaman, $s['bendahara']->id);

        return $pinjaman->fresh();
    }

    protected function jurnalSeimbang(Journal $jurnal): bool
    {
        $jurnal->load('lines');

        return abs($jurnal->totalDebit() - $jurnal->totalKredit()) < 0.01 && $jurnal->totalDebit() > 0;
    }

    public function test_persetujuan_mode_penuh_membuat_satu_pencairan_dan_jurnal_seimbang(): void
    {
        Carbon::setTestNow('2026-03-10 08:00:00');
        $s = $this->siapkan();
        $pinjaman = $this->ajukanDiperiksa($s);

        $this->actingAs($s['ketua'])->post(route('loans.setujui', $pinjaman), [
            'tanggal_mulai' => '2026-03-10',
            'mode_pencairan' => 'penuh',
            'metode_pencairan' => 'tunai',
        ])->assertRedirect(route('loans.show', $pinjaman));

        $pinjaman->refresh();
        $this->assertSame('berjalan', $pinjaman->status);
        $this->assertEquals(1200000, (float) $pinjaman->total_dicairkan);
        $this->assertEquals(0, (float) $pinjaman->sisaBelumDicairkan());
        $this->assertSame(12, $pinjaman->installments()->count());
        $this->assertEquals(144000, (float) $pinjaman->total_bunga);

        $pencairan = LoanDisbursement::firstOrFail();
        $this->assertSame('CR-2026-000001', $pencairan->nomor);
        $this->assertEquals(1200000, (float) $pencairan->jumlah);
        $this->assertSame('tunai', $pencairan->metode);
        $this->assertSame($pinjaman->id, $pencairan->loan_id);

        $jurnal = Journal::where('sumber', 'pinjaman')->where('referensi_id', $pencairan->id)->firstOrFail();
        $this->assertTrue($this->jurnalSeimbang($jurnal));

        $this->actingAs($s['ketua'])->get(route('loans.show', $pinjaman))
            ->assertOk()
            ->assertSee('Pencairan Pinjaman')
            ->assertSee('CR-2026-000001');
    }

    public function test_pencairan_bertahap_jadwal_dari_nilai_dicairkan_dan_pencairan_berikutnya_menyesuaikan_pokok(): void
    {
        Carbon::setTestNow('2026-03-10 08:00:00');
        $s = $this->siapkan();
        $pinjaman = $this->ajukanDiperiksa($s);

        // Setujui mode bertahap: belum ada jadwal, saldo dicairkan 0.
        $this->actingAs($s['ketua'])->post(route('loans.setujui', $pinjaman), [
            'tanggal_mulai' => '2026-03-10',
            'mode_pencairan' => 'bertahap',
        ])->assertRedirect(route('loans.show', $pinjaman));

        $pinjaman->refresh();
        $this->assertSame('disetujui', $pinjaman->status);
        $this->assertEquals(0, (float) $pinjaman->total_dicairkan);
        $this->assertSame(0, $pinjaman->installments()->count());
        $this->assertSame(0, LoanDisbursement::count());
        $this->assertEquals(1200000, (float) $pinjaman->sisaBelumDicairkan());

        // Pencairan pertama 600.000: jadwal dihitung dari nilai yang benar-benar dicairkan.
        $this->actingAs($s['bendahara'])->post(route('loans.disbursement.store', $pinjaman), [
            'tanggal' => '2026-03-10',
            'jumlah' => 600000,
            'metode' => 'tunai',
            'keterangan' => 'Tahap 1',
        ])->assertRedirect(route('loans.show', $pinjaman));

        $pinjaman->refresh();
        $this->assertSame('berjalan', $pinjaman->status);
        $this->assertEquals(600000, (float) $pinjaman->total_dicairkan);
        $this->assertEquals(600000, (float) $pinjaman->sisaBelumDicairkan());
        $pertama = LoanDisbursement::firstOrFail();
        $this->assertSame('CR-2026-000001', $pertama->nomor);

        $jadwal = $pinjaman->installments()->orderBy('ke')->get();
        $this->assertSame(12, $jadwal->count());
        $this->assertEquals(672000, (float) $pinjaman->total_bayar);
        $this->assertEquals(72000, (float) $pinjaman->total_bunga);
        $this->assertEquals(50000, (float) $jadwal[0]->pokok);
        $this->assertEquals(6000, (float) $jadwal[0]->bunga);
        $this->assertTrue($this->jurnalSeimbang(Journal::where('sumber', 'pinjaman')->where('referensi_id', $pertama->id)->firstOrFail()));

        // Kelebihan pencairan ditolak.
        $this->actingAs($s['bendahara'])->from(route('loans.show', $pinjaman))->post(route('loans.disbursement.store', $pinjaman), [
            'tanggal' => '2026-03-11', 'jumlah' => 700000, 'metode' => 'tunai',
        ])->assertSessionHasErrors('jumlah');
        $this->assertSame(1, LoanDisbursement::count());

        // Bayar angsuran pertama (pokok 50.000), lalu cairkan sisa 600.000.
        $layanan = app(LoanService::class);
        $layanan->catatPembayaran($pinjaman, [
            'jenis' => 'angsuran', 'tanggal_bayar' => '2026-03-10', 'jumlah' => (float) $jadwal[0]->total,
        ], $s['bendahara']->id);

        $this->actingAs($s['bendahara'])->post(route('loans.disbursement.store', $pinjaman), [
            'tanggal' => '2026-04-10',
            'jumlah' => 600000,
            'metode' => 'transfer',
            'keterangan' => 'Tahap 2',
        ])->assertRedirect(route('loans.show', $pinjaman));

        $pinjaman->refresh();
        $this->assertEquals(1200000, (float) $pinjaman->total_dicairkan);
        $this->assertEquals(0, (float) $pinjaman->sisaBelumDicairkan());
        $this->assertSame('CR-2026-000002', LoanDisbursement::orderByDesc('id')->firstOrFail()->nomor);

        $semua = LoanInstallment::where('loan_id', $pinjaman->id)->orderBy('ke')->get();
        $this->assertSame(12, $semua->count());
        $this->assertSame('lunas', $semua->firstWhere('ke', 1)->status);
        // Sisa pokok setelah angsuran 1 = 550.000, ditambah pencairan 600.000 = 1.150.000.
        $this->assertEqualsWithDelta(1150000, (float) $semua->where('ke', '>', 1)->sum('pokok'), 0.01);
        $this->assertEqualsWithDelta(1150000, (float) $pinjaman->sisa_pokok, 0.01);
        $this->assertEqualsWithDelta(1150000, (float) $semua->where('ke', '>', 1)->sum(fn ($i) => (float) $i->pokok - (float) $i->pokok_dibayar), 0.01);
        $this->assertEqualsWithDelta(50000, (float) $semua->firstWhere('ke', 1)->pokok, 0.01);
        $this->assertTrue($this->jurnalSeimbang(Journal::where('sumber', 'pinjaman')->where('referensi_id', LoanDisbursement::orderByDesc('id')->firstOrFail()->id)->firstOrFail()));
    }

    public function test_hak_akses_pencairan(): void
    {
        $s = $this->siapkan();
        $pengawas = $this->pengguna('pengawas');
        $pinjaman = $this->ajukanDiperiksa($s);

        $layanan = app(LoanService::class);
        $layanan->setujui($pinjaman, '2026-03-10', $s['ketua']->id, null, 'bertahap');

        $data = ['tanggal' => '2026-03-10', 'jumlah' => 600000, 'metode' => 'tunai'];

        foreach ([$s['kasir'], $pengawas] as $tanpaIzin) {
            $this->actingAs($tanpaIzin)->post(route('loans.disbursement.store', $pinjaman), $data)->assertForbidden();
        }

        $this->actingAs($s['bendahara'])->post(route('loans.disbursement.store', $pinjaman), $data)->assertRedirect(route('loans.show', $pinjaman));
        $this->assertSame(1, LoanDisbursement::count());

        // Hanya ketua (loans.approve) yang boleh menyetujui pengajuan.
        $pinjaman2 = $this->ajukanDiperiksa(['anggota' => $this->anggota(), 'bendahara' => $s['bendahara'], 'ketua' => $s['ketua'], 'kasir' => $s['kasir']]);
        $this->actingAs($s['bendahara'])->post(route('loans.setujui', $pinjaman2), [
            'tanggal_mulai' => '2026-03-10', 'mode_pencairan' => 'penuh',
        ])->assertForbidden();
    }

    public function test_validasi_pencairan_dan_tombol_hanya_untuk_yang_berhak(): void
    {
        $s = $this->siapkan();
        $pinjaman = $this->ajukanDiperiksa($s);
        app(LoanService::class)->setujui($pinjaman, '2026-03-10', $s['ketua']->id, null, 'bertahap');
        $pinjaman->refresh();

        $this->actingAs($s['bendahara'])->get(route('loans.show', $pinjaman))
            ->assertOk()
            ->assertSee('Catat Pencairan')
            ->assertSee('Simpan Pencairan');

        $this->actingAs($s['bendahara'])->post(route('loans.disbursement.store', $pinjaman), [
            'tanggal' => '', 'jumlah' => 0, 'metode' => 'salah',
        ])->assertSessionHasErrors(['tanggal', 'jumlah', 'metode']);

        $this->actingAs($s['kasir'])->get(route('loans.show', $pinjaman))
            ->assertOk()
            ->assertDontSee('Catat Pencairan');
    }
}
