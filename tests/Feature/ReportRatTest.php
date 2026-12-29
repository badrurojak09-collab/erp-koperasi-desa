<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\RatPreparation;
use App\Models\SavingsTransaction;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportRatTest extends TestCase
{
    use RefreshDatabase;

    public function test_laporan_anggota_simpanan_pinjaman_tunggakan_dan_cetak_berkop(): void
    {
        $pengawas = $this->pengguna('pengawas');
        $anggota = $this->anggota(['nama' => 'Siti Aminah', 'status' => 'aktif']);

        SavingsTransaction::create([
            'member_id' => $anggota->id,
            'nomor_transaksi' => 'SIM-2024-000001',
            'jenis' => 'pokok',
            'jumlah' => 100000,
            'tanggal' => now()->toDateString(),
            'status' => 'sah',
        ]);

        $this->actingAs($pengawas)->get('/laporan')
            ->assertOk()
            ->assertSee('Laporan Anggota')
            ->assertSee('Rapat Anggota Tahunan');

        $halaman = [
            'anggota' => 'Laporan Anggota',
            'simpanan' => 'Laporan Simpanan',
            'pinjaman' => 'Laporan Pinjaman',
            'tunggakan' => 'Laporan Tunggakan',
        ];

        foreach ($halaman as $jenis => $judul) {
            $this->actingAs($pengawas)->get('/laporan/'.$jenis)->assertOk()->assertSee($judul);
            $this->actingAs($pengawas)->get('/laporan/'.$jenis.'/cetak')
                ->assertOk()
                ->assertSee(mb_strtoupper($judul))
                ->assertSee('Cetak / Simpan PDF')
                ->assertSee('ttd-wilayah', false);
        }

        $this->actingAs($pengawas)->get('/laporan/anggota')->assertSee('Siti Aminah');
        $this->actingAs($pengawas)->get('/laporan/simpanan')->assertSee('SIM-2024-000001')->assertSee('Rp 100.000');
        $this->actingAs($pengawas)->get('/laporan/anggota/cetak')->assertSee('Siti Aminah');
    }

    public function test_rat_per_tahun_buku_disimpan_dan_dicetak_berkop(): void
    {
        $this->siapkanAkun();
        $bendahara = $this->pengguna('bendahara');
        $kasir = $this->pengguna('kasir');

        $this->actingAs($bendahara)->post('/akuntansi/jurnal', [
            'tanggal' => '2024-06-01',
            'keterangan' => 'Pendapatan bunga 2024',
            'baris' => [
                ['account_id' => Account::where('kode', AccountingService::KAS)->value('id'), 'debit' => 750000, 'kredit' => 0],
                ['account_id' => Account::where('kode', AccountingService::PENDAPATAN_BUNGA)->value('id'), 'debit' => 0, 'kredit' => 750000],
            ],
        ])->assertRedirect();

        $this->actingAs($bendahara)->get('/rat?tahun=2024')->assertOk()->assertSee('Rapat Anggota Tahunan')->assertSee('Rp 750.000');
        $this->actingAs($bendahara)->get('/rat/cetak?tahun=2024')
            ->assertOk()
            ->assertSee('RAPAT ANGGOTA TAHUNAN')
            ->assertSee('Tahun Buku 2024')
            ->assertSee('Rp 750.000')
            ->assertSee('Cetak / Simpan PDF');

        $this->actingAs($bendahara)->post('/rat', [
            'tahun' => 2024,
            'judul' => 'RAT Tahun Buku 2024',
            'tanggal_rat' => '2025-02-20',
            'tempat' => 'Balai Desa Sukamaju',
            'status' => 'siap',
            'catatan' => 'Pengesahan SHU dan laporan pengurus.',
        ])->assertRedirect(route('reports.rat.index', ['tahun' => 2024]))->assertSessionHas('status');

        $this->assertDatabaseHas('rat_preparations', ['tahun' => 2024, 'status' => 'siap', 'tempat' => 'Balai Desa Sukamaju']);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'siapkan_rat']);

        $this->actingAs($bendahara)->post('/rat', [
            'tahun' => 2024,
            'judul' => 'RAT Tahun Buku 2024 (Terlaksana)',
            'tanggal_rat' => '2025-02-20',
            'tempat' => 'Balai Desa Sukamaju',
            'status' => 'terlaksana',
        ])->assertRedirect();
        $this->assertSame(1, RatPreparation::where('tahun', 2024)->count());
        $this->assertSame('terlaksana', RatPreparation::where('tahun', 2024)->firstOrFail()->status);

        $this->actingAs($bendahara)->get('/rat/cetak?tahun=2024')->assertSee('Balai Desa Sukamaju');

        // Kasir hanya dapat melihat, tidak dapat menyimpan RAT.
        $this->actingAs($kasir)->get('/rat?tahun=2024')->assertOk();
        $this->actingAs($kasir)->post('/rat', ['tahun' => 2025, 'status' => 'draf'])->assertForbidden();

        // Validasi tahun dan status.
        $this->actingAs($bendahara)->post('/rat', ['tahun' => 1900, 'status' => 'aneh'])
            ->assertSessionHasErrors(['tahun', 'status']);
    }

    protected function siapkanAkun(): void
    {
        foreach (AccountingService::baganAkunStandar() as $row) {
            Account::create([
                'kode' => $row['kode'], 'nama' => $row['nama'], 'jenis' => $row['jenis'],
                'saldo_normal' => $row['saldo_normal'], 'is_kas' => (bool) ($row['is_kas'] ?? false),
                'is_active' => true,
            ]);
        }
        app(AccountingService::class)->lupakanCache();
    }
}
