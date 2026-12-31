<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\LoanCollateral;
use App\Models\LoanCollateralTransfer;
use App\Models\Member;
use App\Models\User;
use App\Services\LoanService;
use Database\Seeders\AccountingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AgunanTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @return array{bendahara: User, ketua: User, kasir: User, anggota: Member, anggota2: Member}
     */
    protected function siapkan(): array
    {
        $this->seed(AccountingSeeder::class);

        return [
            'bendahara' => $this->pengguna('bendahara'),
            'ketua' => $this->pengguna('ketua'),
            'kasir' => $this->pengguna('kasir'),
            'anggota' => $this->anggota(['nama' => 'Pemilik Agunan']),
            'anggota2' => $this->anggota(['nama' => 'Penerima Agunan']),
        ];
    }

    protected function buatPinjaman(array $s, $anggota, float $pokok = 1200000, bool $lunas = false): Loan
    {
        $layanan = app(LoanService::class);
        $pinjaman = $layanan->ajukan([
            'member_id' => $anggota->id, 'pokok' => $pokok, 'tenor_bulan' => 2,
            'jenis_bunga' => 'flat', 'bunga_persen' => 12,
            'tanggal_pengajuan' => '2026-03-01', 'tujuan' => 'Modal usaha',
        ], $s['kasir']->id);
        $layanan->periksa($pinjaman, $s['bendahara']->id);
        $pinjaman = $layanan->setujui($pinjaman, '2026-03-10', $s['ketua']->id);

        if ($lunas) {
            foreach ($pinjaman->installments()->orderBy('ke')->get() as $ins) {
                $layanan->catatPembayaran($pinjaman, [
                    'jenis' => 'angsuran',
                    'tanggal_bayar' => Carbon::parse($ins->tanggal_jatuh_tempo)->toDateString(),
                    'jumlah' => (float) $ins->total,
                ], $s['bendahara']->id);
            }
        }

        return $pinjaman->fresh();
    }

    public function test_tambah_agunan_mengalihkan_dari_pinjaman_lunas_dan_mencetak_berita_acara(): void
    {
        Carbon::setTestNow('2026-04-01 09:00:00');
        $s = $this->siapkan();

        $asal = $this->buatPinjaman($s, $s['anggota'], 1200000, true);
        $this->assertSame('lunas', $asal->status);
        $tujuan = $this->buatPinjaman($s, $s['anggota2'], 1000000, false);
        $this->assertSame('berjalan', $tujuan->status);

        // Tambah 2 agunan pada pinjaman lunas: otomatis tersedia untuk dialihkan.
        $this->actingAs($s['bendahara'])->post(route('loans.collateral.store', $asal), [
            'nama' => 'Sertifikat Tanah No. 112',
            'jenis' => 'Tanah',
            'estimasi_nilai' => 15000000,
            'nomor_bukti' => 'SHM-112',
            'keterangan' => 'Sawah 1.200 m2',
        ])->assertRedirect(route('loans.show', $asal));

        $this->actingAs($s['bendahara'])->post(route('loans.collateral.store', $asal), [
            'nama' => 'BPKB Sepeda Motor',
            'jenis' => 'Kendaraan',
            'estimasi_nilai' => 8000000,
            'nomor_bukti' => 'BPKB-0912',
        ])->assertRedirect(route('loans.show', $asal));

        $this->assertSame(2, LoanCollateral::count());
        $tanah = LoanCollateral::where('nama', 'Sertifikat Tanah No. 112')->firstOrFail();
        $motor = LoanCollateral::where('nama', 'BPKB Sepeda Motor')->firstOrFail();
        $this->assertSame('tersedia', $tanah->status);
        $this->assertSame('tersedia', $motor->status);

        // Lintas anggota tanpa catatan ditolak.
        $this->actingAs($s['bendahara'])->from(route('loans.show', $asal))->post(route('loans.collateral.transfer', $motor), [
            'loan_tujuan_id' => $tujuan->id,
            'tanggal' => '2026-04-01',
            'alasan' => 'Pengalihan agunan',
        ])->assertSessionHasErrors('catatan');
        $this->assertSame($asal->id, $motor->fresh()->loan_id);

        // Lintas anggota dengan catatan berhasil; riwayat tersimpan lengkap.
        $this->actingAs($s['bendahara'])->post(route('loans.collateral.transfer', $motor), [
            'loan_tujuan_id' => $tujuan->id,
            'tanggal' => '2026-04-01',
            'alasan' => 'Jaminan tambahan pinjaman yang masih berjalan',
            'catatan' => 'Dialihkan ke pinjaman anggota lain dengan persetujuan pemilik',
        ])->assertRedirect(route('loans.show', $tujuan))->assertSessionHas('status');

        $motor->refresh();
        $this->assertSame($tujuan->id, $motor->loan_id);
        $this->assertSame('terpasang', $motor->status);

        $transfer = LoanCollateralTransfer::where('jenis', 'pengalihan')->firstOrFail();
        $this->assertSame($asal->id, $transfer->dari_loan_id);
        $this->assertSame($tujuan->id, $transfer->ke_loan_id);
        $this->assertSame('2026-04-01', $transfer->tanggal->toDateString());
        $this->assertSame($s['bendahara']->id, $transfer->petugas_id);

        $this->actingAs($s['bendahara'])->get(route('loans.collateral.print', [$motor, $transfer]))
            ->assertOk()
            ->assertSee('BERITA ACARA PENGALIHAN AGUNAN')
            ->assertSee('BPKB Sepeda Motor')
            ->assertSee('Pemilik Agunan')
            ->assertSee('Penerima Agunan');

        $halaman = $this->actingAs($s['bendahara'])->get(route('loans.show', $tujuan));
        $halaman->assertOk()->assertSee('BPKB Sepeda Motor')->assertSee('Riwayat Pengalihan / Pengembalian Agunan');

        // Agunan yang masih terpasang pada pinjaman berjalan tidak dapat dialihkan/dikembalikan.
        $this->actingAs($s['bendahara'])->from(route('loans.show', $tujuan))->post(route('loans.collateral.transfer', $motor), [
            'loan_tujuan_id' => $asal->id,
            'alasan' => 'Coba alihkan dari pinjaman aktif',
        ])->assertSessionHasErrors('umum');

        $this->actingAs($s['bendahara'])->from(route('loans.show', $tujuan))->post(route('loans.collateral.return', $motor), [
            'diterima_oleh' => 'Pemilik Agunan',
        ])->assertSessionHasErrors('umum');

        // Agunan yang masih tersedia di pinjaman lunas dapat dikembalikan dan dicetak tanda terimanya.
        $this->actingAs($s['bendahara'])->post(route('loans.collateral.return', $tanah), [
            'tanggal_kembali' => '2026-04-02',
            'diterima_oleh' => 'Pemilik Agunan',
            'catatan' => 'Dikembalikan karena pinjaman lunas',
        ])->assertRedirect(route('loans.show', $asal))->assertSessionHas('status');

        $tanah->refresh();
        $this->assertSame('dikembalikan', $tanah->status);
        $this->assertSame('Pemilik Agunan', $tanah->diterima_oleh);
        $this->assertSame('2026-04-02', $tanah->tanggal_kembali->toDateString());

        $pengembalian = LoanCollateralTransfer::where('jenis', 'pengembalian')->firstOrFail();
        $this->assertNull($pengembalian->ke_loan_id);
        $this->actingAs($s['bendahara'])->get(route('loans.collateral.print', [$tanah, $pengembalian]))
            ->assertOk()
            ->assertSee('TANDA TERIMA PENYERAHAN AGUNAN')
            ->assertSee('Sertifikat Tanah No. 112')
            ->assertSee('Dikembalikan karena pinjaman lunas');

        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tambah_agunan']);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'alihkan_agunan']);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'kembalikan_agunan']);
    }

    public function test_hak_akses_agunan_dan_cetak(): void
    {
        $s = $this->siapkan();
        $pengawas = $this->pengguna('pengawas');
        $pinjaman = $this->buatPinjaman($s, $s['anggota'], 1000000, true);

        foreach ([$s['kasir'], $pengawas] as $tanpaIzin) {
            $this->actingAs($tanpaIzin)->post(route('loans.collateral.store', $pinjaman), [
                'nama' => 'Tanah', 'estimasi_nilai' => 1000000,
            ])->assertForbidden();
        }

        $this->actingAs($s['bendahara'])->post(route('loans.collateral.store', $pinjaman), [
            'nama' => 'Tanah Warisan', 'jenis' => 'Tanah', 'estimasi_nilai' => 5000000,
        ])->assertRedirect(route('loans.show', $pinjaman));
        $agunan = LoanCollateral::firstOrFail();

        // Pengawas boleh melihat halaman detail, tetapi tidak boleh mengelola agunan.
        $this->actingAs($pengawas)->get(route('loans.show', $pinjaman))->assertOk()->assertSee('Tanah Warisan');
        $this->assertDatabaseHas('loan_collaterals', ['nama' => 'Tanah Warisan', 'status' => 'tersedia']);
    }
}
