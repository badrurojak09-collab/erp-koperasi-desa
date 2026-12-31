<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Asset;
use App\Models\AssetDepreciation;
use App\Models\AssetMutation;
use App\Models\AssetTrip;
use App\Models\BusinessUnit;
use App\Models\CashDeposit;
use App\Models\Journal;
use App\Models\Loan;
use App\Models\LoanCollateral;
use App\Models\LoanCollateralTransfer;
use App\Models\LoanDisbursement;
use App\Models\LoanInstallment;
use App\Models\LoanPayment;
use App\Models\LoanRestructuring;
use App\Models\Member;
use App\Models\MemberClosure;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SavingsTransaction;
use App\Models\ShuDistribution;
use App\Models\UmkmGoodsReceipt;
use App\Models\UmkmPartner;
use App\Models\UmkmPayment;
use App\Models\UmkmProduct;
use App\Models\User;
use App\Models\WaMessage;
use App\Services\AccountingService;
use App\Services\SavingsService;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_demo_berjalan_lengkap_tanpa_faker(): void
    {
        $this->seed();

        // Pengguna untuk setiap peran bawaan, ditambah akun demo peran kustom.
        $this->assertSame(9, User::count());
        foreach (array_keys(config('akses.roles')) as $role) {
            $this->assertDatabaseHas('users', ['role' => $role, 'is_active' => true]);
        }
        $this->assertDatabaseHas('roles', ['slug' => 'petugas_unit_usaha', 'is_builtin' => false]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'login']);

        // Akun demo superadmin
        $admin = User::where('email', 'superadmin@koperasi.test')->firstOrFail();
        $this->assertSame('super_admin', $admin->role);
        $this->assertTrue(Hash::check('Koperasi123!', $admin->password));
        $this->assertDatabaseHas('users', ['email' => 'pengawas@koperasi.test', 'role' => 'pengawas']);

        // Anggota puluhan dengan nomor sesuai format
        $this->assertSame(48, Member::count());
        $this->assertSame(0, Member::where('status', 'aktif')->count() === 0 ? 1 : 0);
        $this->assertGreaterThan(30, Member::where('status', 'aktif')->count());

        foreach (Member::pluck('nomor_anggota') as $nomor) {
            $this->assertMatchesRegularExpression('/^ANG-\d{4}-\d{4}$/', $nomor);
        }
        $this->assertSame(48, Member::distinct()->count('nik'));
        $this->assertSame(1, Member::where('nomor_anggota', 'ANG-2022-0001')->count());
        $this->assertSame(1, Member::where('nomor_anggota', 'ANG-2022-0014')->count());

        // Pengaturan koperasi
        $this->assertSame('Koperasi Desa Sukamaju Sejahtera', Pengaturan::get('nama_koperasi'));
        $this->assertSame('Sukamaju', Pengaturan::get('desa'));
        $this->assertNotEmpty(Pengaturan::get('badan_hukum_nomor'));
        $this->assertSame('krem', Pengaturan::get('tema'));
        $this->assertSame('hutan', Pengaturan::get('warna_aksen'));
        $this->assertDatabaseHas('settings', ['key' => 'ketua_nama']);
        $this->assertDatabaseHas('settings', ['key' => 'qris_path']);

        // Data simpanan lengkap untuk semua anggota: pokok, wajib, sebagian sukarela & penarikan.
        $this->assertGreaterThan(400, SavingsTransaction::count());
        $this->assertSame(48, SavingsTransaction::where('jenis', 'pokok')->count());
        $this->assertSame(Member::count(), SavingsTransaction::where('jenis', 'pokok')->distinct()->count('member_id'));
        $this->assertGreaterThan(300, SavingsTransaction::where('jenis', 'wajib')->count());
        $this->assertGreaterThan(0, SavingsTransaction::where('jenis', 'sukarela')->count());
        $this->assertGreaterThan(0, SavingsTransaction::where('jenis', 'penarikan')->count());
        $this->assertSame(0, SavingsTransaction::where('status', '!=', 'sah')->count());
        $this->assertSame(
            SavingsTransaction::count(),
            SavingsTransaction::distinct()->count('nomor_transaksi'),
            'Nomor transaksi demo harus unik.'
        );

        foreach (SavingsTransaction::pluck('nomor_transaksi') as $nomor) {
            $this->assertMatchesRegularExpression('/^SIM-\d{4}-\d{6}$/', (string) $nomor);
        }

        // Saldo sukarela tiap anggota tidak boleh negatif dan pokok tiap anggota sesuai Pengaturan.
        $layanan = app(SavingsService::class);
        foreach (Member::all() as $anggota) {
            $saldo = $layanan->saldoMember($anggota);
            $this->assertGreaterThanOrEqual(0.0, $saldo['sukarela'], 'Saldo sukarela '.$anggota->nomor_anggota.' tidak boleh negatif.');
            if ($anggota->status === 'keluar') {
                $this->assertSame(0.0, (float) $saldo['pokok'], 'Saldo pokok anggota keluar harus 0.');
            } else {
                $this->assertSame((float) Pengaturan::angka('simpanan_pokok'), $saldo['pokok']);
            }
        }
        $this->assertSame($layanan->totalSaldoSemua(), collect(Member::all())->sum(fn ($m) => $layanan->saldoMember($m)['total']));

        // Pinjaman demo: status beragam dan memakai nomor otomatis.
        $this->assertGreaterThanOrEqual(8, Loan::count());
        $this->assertSame(1, Loan::where('status', 'lunas')->count());
        $this->assertGreaterThanOrEqual(3, Loan::where('status', 'berjalan')->count());
        $this->assertSame(1, Loan::where('status', 'diajukan')->count());
        $this->assertSame(1, Loan::where('status', 'diperiksa')->count());
        $this->assertSame(1, Loan::where('status', 'ditolak')->count());
        $this->assertSame(1, Loan::where('jenis_bunga', 'efektif')->count());

        foreach (Loan::pluck('nomor_pinjaman') as $nomor) {
            $this->assertMatchesRegularExpression('/^PIN-\\d{4}-\\d{4}$/', (string) $nomor);
        }
        foreach (LoanPayment::pluck('nomor_kwitansi') as $nomor) {
            $this->assertMatchesRegularExpression('/^BYR-\\d{4}-\\d{6}$/', (string) $nomor);
        }

        // Pinjaman berjalan memiliki jadwal angsuran; ada pembayaran sah dan angsuran menunggak.
        $this->assertSame(12, LoanInstallment::where('loan_id', Loan::where('status', 'berjalan')->firstOrFail()->id)->count());
        $this->assertGreaterThan(0, LoanPayment::where('status', 'sah')->count());
        $this->assertGreaterThan(0, LoanInstallment::where('status', 'terlambat')->count());
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ubah_pengaturan']);

        // Potongan 7: penutupan keanggotaan, pencairan bertahap, agunan, restrukturisasi, WA.
        $this->assertSame(1, Member::where('status', 'keluar')->count());
        $this->assertSame(1, MemberClosure::count());
        $this->assertSame(1, SavingsTransaction::where('jenis', 'penutupan')->count());
        $this->assertGreaterThan(0, (float) MemberClosure::firstOrFail()->total_dikembalikan);
        $this->assertGreaterThanOrEqual(9, Loan::count());
        $pinjamanBertahap = Loan::where('status', 'berjalan')->whereColumn('total_dicairkan', '<', 'pokok')->first();
        $this->assertNotNull($pinjamanBertahap, 'Harus ada pinjaman berjalan yang dicairkan bertahap.');
        $this->assertGreaterThan(1, LoanDisbursement::where('loan_id', $pinjamanBertahap->id)->count());
        $this->assertGreaterThanOrEqual(2, LoanDisbursement::count());
        $this->assertGreaterThanOrEqual(2, LoanCollateral::count());
        $this->assertSame(1, LoanCollateralTransfer::where('jenis', 'pengalihan')->count());
        $this->assertSame(1, LoanRestructuring::where('status', 'disetujui')->count());
        $this->assertGreaterThan(0, WaMessage::count());
        $this->assertGreaterThan(0, WaMessage::where('jenis', 'penutupan_simpanan')->count());
        $this->assertGreaterThan(0, WaMessage::where('jenis', 'pinjaman_disetujui')->count());

        // Potongan 4: akuntansi, SHU 2025 final, unit usaha, dan aset.
        $this->assertSame(33, Account::count()); // 31 akun lama + Utang Gaji + Beban Tunjangan
        $this->assertSame(1, Journal::where('sumber', 'saldo_awal')->count());
        $this->assertSame(1, Journal::where('sumber', 'penutup')->count());
        $this->assertDatabaseHas('period_closings', ['tahun' => 2025]);

        foreach (Journal::with('lines')->get() as $jurnal) {
            $this->assertEqualsWithDelta($jurnal->lines->sum('debit'), $jurnal->lines->sum('kredit'), 0.01, 'Jurnal '.$jurnal->nomor.' harus seimbang.');
        }

        $akuntansi = app(AccountingService::class);
        foreach (['2025-12-31', '2026-12-31'] as $tanggal) {
            $neraca = $akuntansi->neraca($tanggal);
            $this->assertTrue($neraca['seimbang'], 'Neraca per '.$tanggal.' harus seimbang.');
            $this->assertEqualsWithDelta($neraca['total_aset'], $neraca['total_pasiva'], 0.01);
        }

        $shu2025 = ShuDistribution::where('tahun', 2025)->firstOrFail();
        $this->assertSame('final', $shu2025->status);
        $this->assertGreaterThan(0, $shu2025->allocations()->count());
        $this->assertNotNull($shu2025->difinalisasi_at);

        $this->assertGreaterThan(0, BusinessUnit::count());
        $this->assertGreaterThan(0, Product::count());
        $this->assertGreaterThan(0, Sale::where('status', 'sah')->count());
        $this->assertGreaterThan(0, Sale::where('status', 'void')->count());
        $this->assertGreaterThan(0, Purchase::count());
        $this->assertGreaterThan(0, CashDeposit::count());
        $this->assertGreaterThan(0, Journal::where('sumber', 'unit_usaha')->count());

        $this->assertGreaterThan(0, Asset::count());
        $this->assertGreaterThan(0, AssetDepreciation::count());
        $this->assertGreaterThan(0, AssetMutation::count());
        $this->assertGreaterThan(0, Journal::where('sumber', 'aset')->count());

        // Riwayat perjalanan kendaraan: ada yang selesai dan ada yang masih di jalan.
        $this->assertGreaterThan(0, Journal::where('sumber', 'perjalanan')->count(), 'Biaya perjalanan selesai harus berjurnal.');
        $this->assertGreaterThanOrEqual(4, AssetTrip::count());
        $this->assertGreaterThan(0, AssetTrip::where('status', 'selesai')->count());
        $this->assertGreaterThan(0, AssetTrip::where('status', 'jalan')->count());
        foreach (AssetTrip::pluck('nomor') as $nomor) {
            $this->assertMatchesRegularExpression('/^SJ-\d{4}-\d{6}$/', (string) $nomor);
        }

        // Modul UMKM: 8-12 UMKM, 20-30 barang, barang masuk dengan status bayar beragam.
        $this->assertSame(10, UmkmPartner::count());
        $this->assertSame(9, UmkmPartner::where('aktif', true)->count());
        $this->assertGreaterThanOrEqual(20, UmkmProduct::count());
        $this->assertLessThanOrEqual(30, UmkmProduct::count());
        $this->assertSame(6, UmkmGoodsReceipt::count());
        foreach (UmkmGoodsReceipt::pluck('nomor') as $nomor) {
            $this->assertMatchesRegularExpression('/^BM-\d{4}-\d{6}$/', (string) $nomor);
        }
        foreach (UmkmPayment::pluck('nomor_kwitansi') as $nomor) {
            $this->assertMatchesRegularExpression('/^KWT-\d{4}-\d{6}$/', (string) $nomor);
        }

        $statusBayar = UmkmGoodsReceipt::with('payments')->get()->countBy(fn (UmkmGoodsReceipt $r) => $r->status());
        $this->assertGreaterThan(0, $statusBayar->get('lunas', 0), 'Harus ada barang masuk berstatus lunas.');
        $this->assertGreaterThan(0, $statusBayar->get('sebagian', 0), 'Harus ada barang masuk berstatus sebagian.');
        $this->assertGreaterThan(0, $statusBayar->get('belum_bayar', 0), 'Harus ada barang masuk berstatus belum bayar.');
        $this->assertGreaterThan(0, UmkmPayment::count());
        $this->assertGreaterThan(0, Journal::where('sumber', 'umkm')->count());

        foreach (UmkmGoodsReceipt::with('payments')->get() as $receipt) {
            $this->assertGreaterThanOrEqual(-0.005, $receipt->sisa(), 'Sisa utang UMKM tidak boleh negatif.');
            $this->assertLessThanOrEqual((float) $receipt->total + 0.005, $receipt->paidTotal());
        }
        foreach (UmkmProduct::all() as $produk) {
            $this->assertGreaterThan(0, (float) $produk->harga_modal_terakhir);
            $this->assertGreaterThan(0, (float) $produk->harga_jual);
        }

        // Integrasi UMKM ke Unit Usaha dan HPP penjualan.
        $this->assertGreaterThan(0, Product::whereNotNull('umkm_product_id')->count());
        $this->assertGreaterThan(0, Sale::where('status', 'sah')->where('total_hpp', '>', 0)->count());
        $this->assertGreaterThan(0, Journal::where('sumber', 'hpp_penjualan')->count());
    }
}
