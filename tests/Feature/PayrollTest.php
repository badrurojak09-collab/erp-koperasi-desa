<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeComponent;
use App\Models\Journal;
use App\Models\PayrollItem;
use App\Models\PayrollPayment;
use App\Models\PayrollPeriod;
use App\Models\SalaryComponent;
use App\Models\SalaryHistory;
use App\Models\User;
use App\Services\AccountingService;
use App\Support\Pengaturan;
use Database\Seeders\PayrollSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SalaryComponent::pastikanDefault();
    }

    /**
     * @return array<string, mixed>
     */
    protected function dataPegawai(array $ubah = []): array
    {
        return array_merge([
            'user_id' => '',
            'nama' => 'Pegawai Uji',
            'nip' => '199001012020011001',
            'jabatan' => 'karyawan',
            'unit' => 'Kantor Pusat',
            'tanggal_masuk' => '2025-01-02',
            'tanggal_keluar' => '',
            'no_hp' => '081234567890',
            'status' => 'aktif',
            'npwp' => '09.111.222.3-501.000',
            'bank_nama' => 'Bank Jateng',
            'bank_rekening' => '1234567890',
            'gaji_pokok' => 2000000,
        ], $ubah);
    }

    protected function buatPegawai(array $ubah = []): Employee
    {
        return Employee::create(array_merge([
            'nama' => 'Pegawai '.uniqid(),
            'jabatan' => 'karyawan',
            'unit' => 'Kantor Pusat',
            'tanggal_masuk' => '2025-01-02',
            'status' => 'aktif',
            'gaji_pokok' => 2000000,
        ], $ubah));
    }

    protected function tambahKomponen(Employee $pegawai, string $kode, float $nominal): EmployeeComponent
    {
        $master = SalaryComponent::where('kode', $kode)->firstOrFail();

        return EmployeeComponent::create([
            'employee_id' => $pegawai->id,
            'salary_component_id' => $master->id,
            'nama' => $master->nama,
            'jenis' => $master->jenis,
            'nominal' => $nominal,
            'aktif' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function dataPengaturanGaji(array $ubah = []): array
    {
        return array_merge([
            'gaji_pokok_default' => 1500000,
            'gaji_tunjangan_jabatan_default' => 300000,
            'gaji_tunjangan_transport_default' => 150000,
            'gaji_tunjangan_komunikasi_default' => 100000,
            'gaji_potongan_bpjs_default' => 100000,
            'gaji_potongan_koperasi_default' => 50000,
            'gaji_judul_slip' => 'SLIP GAJI PEGAWAI',
            'gaji_judul_rekap' => 'REKAP GAJI PEGAWAI',
            'gaji_bendahara_nama' => 'Siti Aminah',
            'gaji_ketua_nama' => 'H. Slamet Riyadi',
        ], $ubah);
    }

    protected function buatPeriode(int $bulan = 11, int $tahun = 2026, array $ubah = []): PayrollPeriod
    {
        return PayrollPeriod::create(array_merge([
            'bulan' => $bulan,
            'tahun' => $tahun,
            'status' => 'draf',
            'catatan' => 'Gaji bulanan',
        ], $ubah));
    }

    public function test_crud_pegawai_tautan_akun_filter_pencarian_dan_validasi(): void
    {
        $admin = $this->pengguna('super_admin');
        $akun = $this->pengguna('kasir', ['name' => 'Dewi Lestari']);

        $this->actingAs($admin)->get('/penggajian/pegawai')->assertOk()
            ->assertSee('Data Pegawai')
            ->assertSee('Tambah Pegawai');

        $this->actingAs($admin)->get('/penggajian/pegawai/baru')->assertOk()
            ->assertSee('Tautkan Akun Pengguna')
            ->assertSee('Gaji Pokok');

        // Tambah pegawai yang ditautkan ke akun pengguna.
        $this->actingAs($admin)->post('/penggajian/pegawai', $this->dataPegawai([
            'user_id' => $akun->id,
            'nama' => 'Dewi Lestari',
            'jabatan' => 'kasir',
        ]))->assertRedirect();
        $dewi = Employee::where('nama', 'Dewi Lestari')->firstOrFail();
        $this->assertSame($akun->id, $dewi->user_id);
        $this->assertSame(1, SalaryHistory::where('employee_id', $dewi->id)->count());

        // Tambah pegawai tanpa akun.
        $this->actingAs($admin)->post('/penggajian/pegawai', $this->dataPegawai([
            'nama' => 'Rina Kusumawati', 'jabatan' => 'kasir', 'unit' => 'Unit Usaha Toko', 'gaji_pokok' => 1800000,
        ]))->assertRedirect();
        $rina = Employee::where('nama', 'Rina Kusumawati')->firstOrFail();
        $this->assertNull($rina->user_id);

        // Nama boleh mengikuti akun bila dikosongkan.
        $akunLain = $this->pengguna('pengurus', ['name' => 'Budi Santoso']);
        $this->actingAs($admin)->post('/penggajian/pegawai', $this->dataPegawai([
            'user_id' => $akunLain->id, 'nama' => '', 'jabatan' => 'manager',
        ]))->assertRedirect();
        $this->assertDatabaseHas('employees', ['nama' => 'Budi Santoso', 'user_id' => $akunLain->id]);

        // Akun yang sama tidak boleh ditautkan dua kali.
        $this->actingAs($admin)->post('/penggajian/pegawai', $this->dataPegawai([
            'user_id' => $akun->id, 'nama' => 'Duplikat Akun',
        ]))->assertSessionHasErrors('user_id');

        // Validasi gaji pokok wajib > 0 dan field wajib.
        $this->actingAs($admin)->post('/penggajian/pegawai', $this->dataPegawai([
            'nama' => 'Gaji Nol', 'gaji_pokok' => 0,
        ]))->assertSessionHasErrors('gaji_pokok');
        $this->actingAs($admin)->post('/penggajian/pegawai', [])->assertSessionHasErrors(['jabatan', 'tanggal_masuk', 'status', 'gaji_pokok']);
        $this->assertDatabaseMissing('employees', ['nama' => 'Gaji Nol']);

        // Filter dan pencarian.
        $this->actingAs($admin)->get('/penggajian/pegawai?q=Rina')->assertOk()
            ->assertSee('Rina Kusumawati')->assertDontSee('Dewi Lestari');
        $this->actingAs($admin)->get('/penggajian/pegawai?jabatan=kasir&unit=Unit+Usaha+Toko')->assertOk()
            ->assertSee('Rina Kusumawati')->assertDontSee('Budi Santoso');

        // Ubah data pegawai.
        $this->actingAs($admin)->get('/penggajian/pegawai/'.$rina->id)->assertOk()
            ->assertSee('Rina Kusumawati')->assertSee('Gaji &amp; Komponen', false);
        $this->actingAs($admin)->get('/penggajian/pegawai/'.$rina->id.'/ubah')->assertOk()->assertSee('Ubah Data Pegawai');
        $this->actingAs($admin)->put('/penggajian/pegawai/'.$rina->id, $this->dataPegawai([
            'nama' => 'Rina Kusumawati', 'jabatan' => 'kasir', 'unit' => 'Unit Usaha Toko',
            'status' => 'nonaktif', 'tanggal_keluar' => '2026-11-30', 'gaji_pokok' => 2100000,
            'nip' => '', 'npwp' => '', 'bank_nama' => '', 'bank_rekening' => '',
        ]))->assertRedirect(route('payroll.employees.show', $rina));

        $rina->refresh();
        $this->assertSame('nonaktif', $rina->status);
        $this->assertSame('2026-11-30', $rina->tanggal_keluar->toDateString());
        $this->assertEquals(2100000, $rina->gaji_pokok);
        $this->assertSame(2, SalaryHistory::where('employee_id', $rina->id)->count());

        $this->actingAs($admin)->get('/penggajian/pegawai?status=nonaktif')->assertOk()
            ->assertSee('Rina Kusumawati')->assertDontSee('Dewi Lestari');

        // Hapus pegawai yang belum punya riwayat penggajian.
        $this->actingAs($admin)->delete('/penggajian/pegawai/'.$rina->id)->assertRedirect(route('payroll.employees.index'));
        $this->assertDatabaseMissing('employees', ['id' => $rina->id]);
    }

    public function test_komponen_gaji_master_manual_dan_riwayat_perubahan_gaji(): void
    {
        $bendahara = $this->pengguna('bendahara');

        $this->actingAs($bendahara)->get('/penggajian/komponen')->assertOk()
            ->assertSee('Komponen Gaji')->assertSee('Tunjangan Jabatan');

        // CRUD komponen master.
        $this->actingAs($bendahara)->post('/penggajian/komponen', [
            'kode' => '', 'nama' => 'Tunjangan Kesehatan', 'jenis' => 'tunjangan_tetap',
            'nominal_default' => 200000, 'aktif' => '1', 'urutan' => 5,
        ])->assertRedirect(route('payroll.components.index'));
        $komponen = SalaryComponent::where('nama', 'Tunjangan Kesehatan')->firstOrFail();
        $this->assertSame('tunjangan_kesehatan', $komponen->kode);
        $this->assertSame('tunjangan_tetap', $komponen->jenis);

        $this->actingAs($bendahara)->get('/penggajian/komponen/'.$komponen->id.'/ubah')->assertOk()->assertSee('Tunjangan Kesehatan');
        $this->actingAs($bendahara)->put('/penggajian/komponen/'.$komponen->id, [
            'kode' => $komponen->kode, 'nama' => 'Tunjangan Kesehatan Keluarga', 'jenis' => 'tunjangan_tetap',
            'nominal_default' => 250000, 'aktif' => '0', 'urutan' => 6,
        ])->assertRedirect(route('payroll.components.index'));
        $komponen->refresh();
        $this->assertSame('Tunjangan Kesehatan Keluarga', $komponen->nama);
        $this->assertFalse($komponen->aktif);
        $this->assertEquals(250000, $komponen->nominal_default);

        $this->actingAs($bendahara)->post('/penggajian/komponen', ['nama' => '', 'jenis' => 'bukan'])->assertSessionHasErrors(['nama', 'jenis']);
        $this->actingAs($bendahara)->delete('/penggajian/komponen/'.$komponen->id)->assertRedirect(route('payroll.components.index'));
        $this->assertDatabaseMissing('salary_components', ['id' => $komponen->id]);

        // Pegawai dengan gaji awal lewat HTTP tercatat di riwayat.
        $this->actingAs($bendahara)->post('/penggajian/pegawai', $this->dataPegawai([
            'nama' => 'Agus Prasetyo', 'jabatan' => 'karyawan', 'gaji_pokok' => 2000000,
        ]))->assertRedirect();
        $agus = Employee::where('nama', 'Agus Prasetyo')->firstOrFail();
        $this->assertSame(1, SalaryHistory::where('employee_id', $agus->id)->count());

        $master = SalaryComponent::query()->pluck('id', 'kode');
        $this->actingAs($bendahara)->get('/penggajian/pegawai/'.$agus->id.'/gaji')->assertOk()
            ->assertSee('Gaji &amp; Komponen: Agus Prasetyo', false)
            ->assertSee('Riwayat Perubahan Gaji');

        $this->actingAs($bendahara)->put('/penggajian/pegawai/'.$agus->id.'/gaji', [
            'gaji_pokok' => 2500000,
            'komponen' => [
                $master['tunjangan_jabatan'] => ['aktif' => '1', 'nominal' => 400000],
                $master['tunjangan_transport'] => ['aktif' => '0', 'nominal' => 150000],
            ],
            'manual_baru' => [
                ['nama' => 'Honor Rapat', 'jenis' => 'tunjangan_tidak_tetap', 'nominal' => 150000],
                ['nama' => 'BPJS Kesehatan', 'jenis' => 'potongan', 'nominal' => 100000],
                ['nama' => '', 'jenis' => 'potongan', 'nominal' => 0],
            ],
        ])->assertRedirect(route('payroll.employees.salary.edit', $agus));

        $agus->refresh();
        $this->assertEquals(2500000, $agus->gaji_pokok);
        $this->assertSame(3, $agus->components()->count());
        $this->assertDatabaseHas('employee_components', [
            'employee_id' => $agus->id, 'nama' => 'Honor Rapat', 'jenis' => 'tunjangan_tidak_tetap', 'nominal' => 150000,
        ]);
        $this->assertSame(2, SalaryHistory::where('employee_id', $agus->id)->count());
        $histori = SalaryHistory::where('employee_id', $agus->id)->orderByDesc('id')->firstOrFail();
        $this->assertEquals(2000000, $histori->gaji_pokok_lama);
        $this->assertEquals(2500000, $histori->gaji_pokok_baru);
        $this->assertCount(0, $histori->komponen_lama);
        $this->assertCount(3, $histori->komponen_baru);

        // Ubah gaji pokok saja: komponen tetap dipertahankan, riwayat bertambah.
        $this->actingAs($bendahara)->put('/penggajian/pegawai/'.$agus->id.'/gaji', ['gaji_pokok' => 2750000])
            ->assertRedirect(route('payroll.employees.salary.edit', $agus));
        $agus->refresh();
        $this->assertEquals(2750000, $agus->gaji_pokok);
        $this->assertSame(3, $agus->components()->count());
        $this->assertSame(3, SalaryHistory::where('employee_id', $agus->id)->count());
        $terakhir = SalaryHistory::where('employee_id', $agus->id)->orderByDesc('id')->firstOrFail();
        $this->assertEquals(2500000, $terakhir->gaji_pokok_lama);
        $this->assertEquals(2750000, $terakhir->gaji_pokok_baru);

        // Validasi gaji pokok > 0.
        $this->actingAs($bendahara)->from('/penggajian/pegawai/'.$agus->id.'/gaji')
            ->put('/penggajian/pegawai/'.$agus->id.'/gaji', ['gaji_pokok' => 0])->assertSessionHasErrors('gaji_pokok');
        $this->actingAs($bendahara)->put('/penggajian/pegawai/'.$agus->id, $this->dataPegawai([
            'nama' => 'Agus Prasetyo', 'gaji_pokok' => 0,
        ]))->assertSessionHasErrors('gaji_pokok');

        // Komponen yang sudah dipakai pegawai tidak dapat dihapus.
        $this->actingAs($bendahara)->delete('/penggajian/komponen/'.$master['tunjangan_jabatan'])->assertSessionHasErrors('komponen');
        $this->assertDatabaseHas('salary_components', ['id' => $master['tunjangan_jabatan']]);
    }

    public function test_hitung_gaji_massal_hanya_pegawai_aktif_dan_edit_rincian_draf(): void
    {
        $bendahara = $this->pengguna('bendahara');

        $aktif = $this->buatPegawai(['nama' => 'Pegawai Aktif', 'gaji_pokok' => 2000000, 'unit' => 'Kantor Pusat']);
        $this->tambahKomponen($aktif, 'tunjangan_jabatan', 300000);
        $this->tambahKomponen($aktif, 'honor_rapat', 200000);
        $this->tambahKomponen($aktif, 'bpjs_kesehatan', 100000);
        $this->tambahKomponen($aktif, 'potongan_koperasi', 50000);

        $aktifDua = $this->buatPegawai(['nama' => 'Pegawai Aktif Dua', 'gaji_pokok' => 1500000]);
        $nonaktif = $this->buatPegawai(['nama' => 'Pegawai Nonaktif', 'gaji_pokok' => 3000000, 'status' => 'nonaktif']);

        $this->actingAs($bendahara)->get('/penggajian/periode/baru')->assertOk()->assertSee('Buat Periode Penggajian');
        $this->actingAs($bendahara)->post('/penggajian/periode', ['bulan' => 11, 'tahun' => 2026, 'catatan' => 'Gaji November'])
            ->assertRedirect();
        $periode = PayrollPeriod::firstOrFail();
        $this->assertSame('draf', $periode->status);
        $this->assertSame('November 2026', $periode->nama());

        // Periode ganda ditolak.
        $this->actingAs($bendahara)->post('/penggajian/periode', ['bulan' => 11, 'tahun' => 2026])->assertSessionHasErrors('bulan');
        $this->actingAs($bendahara)->post('/penggajian/periode', ['bulan' => 13, 'tahun' => 2026])->assertSessionHasErrors('bulan');

        $this->actingAs($bendahara)->get('/penggajian/periode/'.$periode->id)->assertOk()
            ->assertSee('Hitung Gaji')->assertSee('Belum ada rincian gaji');

        // Hitung gaji massal: hanya pegawai aktif.
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode->id.'/hitung')->assertRedirect(route('payroll.periods.show', $periode));
        $this->assertSame(2, PayrollItem::where('payroll_period_id', $periode->id)->count());
        $this->assertDatabaseMissing('payroll_items', ['employee_id' => $nonaktif->id]);

        $item = PayrollItem::where('payroll_period_id', $periode->id)->where('employee_id', $aktif->id)->firstOrFail();
        $this->assertEquals(2000000, $item->gaji_pokok);
        $this->assertEquals(300000, $item->total_tunjangan_tetap);
        $this->assertEquals(200000, $item->total_tunjangan_tidak_tetap);
        $this->assertEquals(2500000, $item->total_pendapatan);
        $this->assertEquals(150000, $item->total_potongan);
        $this->assertEquals(2350000, $item->gaji_bersih);
        $this->assertCount(3, $item->rincian_pendapatan);
        $this->assertCount(2, $item->rincian_potongan);

        // Hitung ulang pada draf mengganti rincian, tidak menggandakan.
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode->id.'/hitung')->assertRedirect();
        $this->assertSame(2, PayrollItem::where('payroll_period_id', $periode->id)->count());

        // Edit rincian per pegawai sebelum finalisasi: tambah honor dan ubah potongan.
        $item = PayrollItem::where('payroll_period_id', $periode->id)->where('employee_id', $aktif->id)->firstOrFail();
        $this->actingAs($bendahara)->get('/penggajian/periode/'.$periode->id.'/item/'.$item->id.'/ubah')->assertOk()
            ->assertSee('Ubah Rincian Gaji')->assertSee('Tunjangan Tidak Tetap');
        $this->actingAs($bendahara)->put('/penggajian/periode/'.$periode->id.'/item/'.$item->id, [
            'gaji_pokok' => 2100000,
            'tunjangan_tetap' => [['nama' => 'Tunjangan Jabatan', 'nominal' => 300000], ['nama' => '', 'nominal' => 0]],
            'tunjangan_tidak_tetap' => [['nama' => 'Honor Rapat', 'nominal' => 250000], ['nama' => '', 'nominal' => 0]],
            'potongan' => [['nama' => 'BPJS Kesehatan', 'nominal' => 100000], ['nama' => 'Potongan Koperasi', 'nominal' => 50000]],
            'catatan' => 'Honor rapat pengurus',
        ])->assertRedirect(route('payroll.periods.show', $periode));

        $item->refresh();
        $this->assertEquals(2100000, $item->gaji_pokok);
        $this->assertEquals(550000, round($item->total_tunjangan_tetap + $item->total_tunjangan_tidak_tetap, 2));
        $this->assertEquals(2650000, $item->total_pendapatan);
        $this->assertEquals(150000, $item->total_potongan);
        $this->assertEquals(2500000, $item->gaji_bersih);
        $this->assertSame('Honor rapat pengurus', $item->catatan);

        // Validasi gaji pokok > 0 pada rincian.
        $this->actingAs($bendahara)->put('/penggajian/periode/'.$periode->id.'/item/'.$item->id, ['gaji_pokok' => 0])
            ->assertSessionHasErrors('gaji_pokok');

        // Hapus draf periode.
        $this->actingAs($bendahara)->delete('/penggajian/periode/'.$periode->id)->assertRedirect(route('payroll.periods.index'));
        $this->assertDatabaseMissing('payroll_periods', ['id' => $periode->id]);
        $this->assertDatabaseMissing('payroll_items', ['payroll_period_id' => $periode->id]);
    }

    public function test_finalisasi_mengunci_periode_dan_membuat_jurnal_beban_gaji_seimbang(): void
    {
        $bendahara = $this->pengguna('bendahara');

        $a = $this->buatPegawai(['nama' => 'Pegawai A', 'gaji_pokok' => 2000000]);
        $this->tambahKomponen($a, 'tunjangan_jabatan', 300000);
        $this->tambahKomponen($a, 'honor_rapat', 200000);
        $b = $this->buatPegawai(['nama' => 'Pegawai B', 'gaji_pokok' => 1500000]);
        $this->tambahKomponen($b, 'tunjangan_transport', 100000);

        $periode = $this->buatPeriode(11, 2026);
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode->id.'/hitung')->assertRedirect();
        $item = PayrollItem::where('payroll_period_id', $periode->id)->where('employee_id', $a->id)->firstOrFail();

        $this->assertSame(0, Journal::where('sumber', 'penggajian')->count());
        $this->assertSame(0, PayrollPeriod::where('status', 'final')->count());

        // Finalisasi: status final, jurnal beban gaji + beban tunjangan vs utang gaji.
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode->id.'/finalisasi')->assertRedirect(route('payroll.periods.show', $periode));
        $periode->refresh();
        $this->assertSame('final', $periode->status);
        $this->assertNotNull($periode->difinalisasi_at);
        $this->assertSame($bendahara->id, (int) $periode->difinalisasi_oleh);

        $jurnal = Journal::where('sumber', 'penggajian')->with('lines.account')->get();
        $this->assertCount(1, $jurnal);
        $j = $jurnal->first();
        $this->assertSame($periode->getMorphClass(), $j->referensi_type);
        $this->assertSame($periode->id, (int) $j->referensi_id);
        $this->assertEquals(4100000, $j->totalDebit());
        $this->assertEquals(4100000, $j->totalKredit());

        $akun = fn (string $kode) => $j->lines->first(fn ($l) => $l->account?->kode === $kode);
        $this->assertEquals(3500000, $akun(AccountingService::BEBAN_GAJI)->debit);
        $this->assertEquals(600000, $akun(AccountingService::BEBAN_TUNJANGAN)->debit);
        $this->assertEquals(4100000, $akun(AccountingService::UTANG_GAJI)->kredit);
        $this->assertTrue((bool) $j->tanggal->isSameDay('2026-11-30'));

        // Finalisasi ulang dan hitung ulang ditolak; rincian terkunci.
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode->id.'/finalisasi')->assertSessionHasErrors('periode');
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode->id.'/hitung')->assertSessionHasErrors('periode');
        $this->assertSame('final', $periode->fresh()->status);
        $this->assertSame(2, PayrollItem::where('payroll_period_id', $periode->id)->count());

        $this->actingAs($bendahara)->get('/penggajian/periode/'.$periode->id.'/item/'.$item->id.'/ubah')->assertRedirect();
        $this->actingAs($bendahara)->put('/penggajian/periode/'.$periode->id.'/item/'.$item->id, [
            'gaji_pokok' => 9000000,
            'tunjangan_tetap' => [], 'tunjangan_tidak_tetap' => [], 'potongan' => [],
        ])->assertSessionHasErrors('rincian');
        $this->assertEquals(2000000, $item->fresh()->gaji_pokok);
        $this->actingAs($bendahara)->delete('/penggajian/periode/'.$periode->id)->assertSessionHasErrors('periode');
        $this->assertDatabaseHas('payroll_periods', ['id' => $periode->id, 'status' => 'final']);

        // Memanggil jurnal finalisasi dua kali tidak menambah jurnal.
        $service = app(AccountingService::class);
        $service->dariFinalisasiGaji($periode->fresh());
        $service->dariFinalisasiGaji($periode->fresh());
        $this->assertSame(1, Journal::where('sumber', 'penggajian')->count());
    }

    public function test_pembayaran_per_pegawai_dan_massal_status_serta_jurnal_tidak_dobel(): void
    {
        $bendahara = $this->pengguna('bendahara');

        $a = $this->buatPegawai(['nama' => 'Pegawai Bayar A', 'gaji_pokok' => 2000000]);
        $this->tambahKomponen($a, 'bpjs_kesehatan', 100000);
        $b = $this->buatPegawai(['nama' => 'Pegawai Bayar B', 'gaji_pokok' => 1500000]);
        $this->tambahKomponen($b, 'potongan_koperasi', 50000);

        $periode = $this->buatPeriode(11, 2026);
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode->id.'/hitung')->assertRedirect();
        $itemA = PayrollItem::where('payroll_period_id', $periode->id)->where('employee_id', $a->id)->firstOrFail();
        $itemB = PayrollItem::where('payroll_period_id', $periode->id)->where('employee_id', $b->id)->firstOrFail();

        // Pembayaran ditolak sebelum finalisasi.
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode->id.'/item/'.$itemA->id.'/bayar', [
            'tanggal' => '2026-11-28', 'metode' => 'tunai',
        ])->assertSessionHasErrors('periode');
        $this->assertSame(0, PayrollPayment::count());
        $this->assertSame(0, Journal::where('sumber', 'penggajian')->count());

        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode->id.'/finalisasi')->assertRedirect();
        $this->assertSame(1, Journal::where('sumber', 'penggajian')->count());

        // Validasi pembayaran.
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode->id.'/item/'.$itemA->id.'/bayar', [])
            ->assertSessionHasErrors(['tanggal', 'metode']);
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode->id.'/item/'.$itemA->id.'/bayar', [
            'tanggal' => '2026-11-28', 'metode' => 'giro',
        ])->assertSessionHasErrors('metode');

        // Bayar per pegawai A tunai.
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode->id.'/item/'.$itemA->id.'/bayar', [
            'tanggal' => '2026-11-28', 'metode' => 'tunai', 'catatan' => 'Bayar tunai',
        ])->assertRedirect(route('payroll.periods.show', $periode));

        $itemA->refresh();
        $periode->refresh();
        $this->assertTrue($itemA->dibayar);
        $this->assertSame('2026-11-28', $itemA->tanggal_bayar->toDateString());
        $this->assertSame('tunai', $itemA->metode_pembayaran);
        $this->assertSame('final', $periode->status);
        $this->assertSame(1, PayrollPayment::count());
        $paymentA = PayrollPayment::where('payroll_item_id', $itemA->id)->firstOrFail();
        $this->assertSame('PG-202611-0001', $paymentA->nomor);
        $this->assertEquals(1900000, $paymentA->jumlah);

        $jurnalA = Journal::where('sumber', 'penggajian')->where('referensi_type', $paymentA->getMorphClass())->where('referensi_id', $paymentA->id)->with('lines.account')->firstOrFail();
        $this->assertEquals(1900000, $jurnalA->totalDebit());
        $this->assertEquals(1900000, $jurnalA->totalKredit());
        $this->assertEquals(1900000, $jurnalA->lines->first(fn ($l) => $l->account?->kode === AccountingService::UTANG_GAJI)->debit);
        $this->assertEquals(1900000, $jurnalA->lines->first(fn ($l) => $l->account?->kode === AccountingService::KAS)->kredit);
        $this->assertNull($jurnalA->lines->first(fn ($l) => $l->account?->kode === AccountingService::BANK));
        $this->assertSame(2, Journal::where('sumber', 'penggajian')->count());

        // Bayar per pegawai B transfer -> periode menjadi dibayar.
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode->id.'/item/'.$itemB->id.'/bayar', [
            'tanggal' => '2026-11-29', 'metode' => 'transfer', 'catatan' => 'Transfer bank',
        ])->assertRedirect();
        $this->assertSame('dibayar', $periode->fresh()->status);
        $this->assertSame(2, PayrollPayment::count());
        $this->assertSame(3, Journal::where('sumber', 'penggajian')->count());
        $paymentB = PayrollPayment::where('payroll_item_id', $itemB->id)->firstOrFail();
        $jurnalB = Journal::where('referensi_type', $paymentB->getMorphClass())->where('referensi_id', $paymentB->id)->with('lines.account')->firstOrFail();
        $this->assertEquals(1450000, $jurnalB->lines->first(fn ($l) => $l->account?->kode === AccountingService::BANK)->kredit);

        // Edit pembayaran A: ganti tunai menjadi transfer. Jurnal dan record yang sama diperbarui, tidak dobel.
        $jurnalIdA = $jurnalA->id;
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode->id.'/item/'.$itemA->id.'/bayar', [
            'tanggal' => '2026-11-30', 'metode' => 'transfer', 'catatan' => 'Koreksi ke transfer',
        ])->assertRedirect();
        $this->assertSame(2, PayrollPayment::count());
        $this->assertSame(3, Journal::where('sumber', 'penggajian')->count());
        $this->assertSame($paymentA->id, PayrollPayment::where('payroll_item_id', $itemA->id)->firstOrFail()->id);
        $this->assertSame('transfer', $itemA->fresh()->metode_pembayaran);
        $this->assertSame('2026-11-30', $itemA->fresh()->tanggal_bayar->toDateString());

        $jurnalA2 = Journal::findOrFail($jurnalIdA);
        $jurnalA2->load('lines.account');
        $this->assertSame(1, Journal::where('referensi_type', $paymentA->getMorphClass())->where('referensi_id', $paymentA->id)->count());
        $this->assertEquals(1900000, $jurnalA2->totalDebit());
        $this->assertEquals(1900000, $jurnalA2->totalKredit());
        $this->assertEquals(1900000, $jurnalA2->lines->first(fn ($l) => $l->account?->kode === AccountingService::BANK)->kredit);
        $this->assertNull($jurnalA2->lines->first(fn ($l) => $l->account?->kode === AccountingService::KAS));
        $this->assertSame('2026-11-30', $jurnalA2->tanggal->toDateString());
        $this->assertSame('dibayar', $periode->fresh()->status);

        // Massal saat semua sudah dibayar: tidak ada pembayaran atau jurnal baru.
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode->id.'/bayar-massal', [
            'tanggal' => '2026-11-30', 'metode' => 'tunai', 'catatan' => 'Ulangi',
        ])->assertRedirect(route('payroll.periods.show', $periode))->assertSessionHas('info');
        $this->assertSame(2, PayrollPayment::count());
        $this->assertSame(3, Journal::where('sumber', 'penggajian')->count());

        // Massal untuk periode final berikutnya membayar yang belum dibayar saja.
        $periode2 = $this->buatPeriode(12, 2026);
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode2->id.'/hitung')->assertRedirect();
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode2->id.'/finalisasi')->assertRedirect();
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode2->id.'/bayar-massal', [
            'tanggal' => '2026-12-28', 'metode' => 'tunai', 'catatan' => 'Bayar massal',
        ])->assertRedirect()->assertSessionHas('status');
        $this->assertSame('dibayar', $periode2->fresh()->status);
        $this->assertSame(4, PayrollPayment::count());

        // Panggil jurnal pembayaran dua kali: tetap satu jurnal per pembayaran.
        $akuntansi = app(AccountingService::class);
        $akuntansi->dariPembayaranGaji($paymentA->fresh());
        $akuntansi->dariPembayaranGaji($paymentA->fresh());
        $this->assertSame(1, Journal::where('referensi_type', $paymentA->getMorphClass())->where('referensi_id', $paymentA->id)->count());

        foreach (Journal::with('lines')->where('sumber', 'penggajian')->get() as $jurnal) {
            $this->assertEquals($jurnal->totalDebit(), $jurnal->totalKredit(), 'Jurnal '.$jurnal->nomor.' harus seimbang.');
        }
    }

    public function test_cetak_slip_dan_rekap_berkop_serta_pengaturan_gaji(): void
    {
        $bendahara = $this->pengguna('bendahara');

        $this->actingAs($bendahara)->get('/pengaturan/penggajian')->assertOk()
            ->assertSee('Pengaturan Penggajian')->assertSee('Komponen Gaji Default');

        // Validasi pengaturan.
        $this->actingAs($bendahara)->put('/pengaturan/penggajian', ['gaji_pokok_default' => -5])->assertSessionHasErrors('gaji_pokok_default');

        $this->actingAs($bendahara)->put('/pengaturan/penggajian', $this->dataPengaturanGaji([
            'gaji_pokok_default' => 1600000,
            'gaji_tunjangan_jabatan_default' => 350000,
            'gaji_judul_slip' => 'SLIP GAJI KOPERASI DESA',
            'gaji_judul_rekap' => 'DAFTAR GAJI BULANAN',
            'gaji_bendahara_nama' => 'Siti Aminah, S.E.',
            'gaji_ketua_nama' => 'H. Slamet Riyadi, S.Pd.',
        ]))->assertRedirect(route('settings.payroll.index'))->assertSessionHas('status');

        $this->assertSame('1600000', Pengaturan::get('gaji_pokok_default'));
        $this->assertSame('SLIP GAJI KOPERASI DESA', Pengaturan::get('gaji_judul_slip'));
        $this->assertSame('DAFTAR GAJI BULANAN', Pengaturan::get('gaji_judul_rekap'));
        $this->assertSame('Siti Aminah, S.E.', Pengaturan::get('gaji_bendahara_nama'));
        $this->assertSame('H. Slamet Riyadi, S.Pd.', Pengaturan::get('gaji_ketua_nama'));
        $this->assertEquals(350000, SalaryComponent::where('kode', 'tunjangan_jabatan')->firstOrFail()->nominal_default);

        $a = $this->buatPegawai(['nama' => 'Agus Prasetyo', 'nip' => '199001012020011001', 'jabatan' => 'karyawan', 'unit' => 'Unit Simpan Pinjam', 'gaji_pokok' => 2000000]);
        $this->tambahKomponen($a, 'honor_rapat', 200000);
        $this->tambahKomponen($a, 'bpjs_kesehatan', 100000);

        $periode = $this->buatPeriode(11, 2026);
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode->id.'/hitung')->assertRedirect();
        $item = PayrollItem::where('payroll_period_id', $periode->id)->firstOrFail();
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode->id.'/finalisasi')->assertRedirect();
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode->id.'/bayar-massal', [
            'tanggal' => '2026-11-29', 'metode' => 'transfer',
        ])->assertRedirect();

        // Slip gaji per pegawai.
        $slip = $this->actingAs($bendahara)->get('/penggajian/periode/'.$periode->id.'/item/'.$item->id.'/slip');
        $slip->assertOk()
            ->assertSee('SLIP GAJI KOPERASI DESA')
            ->assertSee('Periode November 2026')
            ->assertSee('Agus Prasetyo')
            ->assertSee('199001012020011001')
            ->assertSee('Unit Simpan Pinjam')
            ->assertSee('Gaji Pokok')
            ->assertSee('Honor Rapat')
            ->assertSee('BPJS Kesehatan')
            ->assertSee('Total Pendapatan')
            ->assertSee('Total Potongan')
            ->assertSee('GAJI BERSIH DITERIMA')
            ->assertSee('Rp 2.100.000')
            ->assertSee('Siti Aminah, S.E.')
            ->assertSee('Bendahara Koperasi')
            ->assertSee('ttd-grid', false)
            ->assertSee('print-toolbar', false)
            ->assertSee('@bottom-right', false)
            ->assertSee('counter(page)', false);
        $this->assertStringContainsString('KOPERASI DESA SUKAMAJU SEJAHTERA', strtoupper($slip->getContent()));
        $this->assertStringContainsString('font-weight: 700', $slip->getContent());

        // Rekap gaji per periode.
        $rekap = $this->actingAs($bendahara)->get('/penggajian/periode/'.$periode->id.'/rekap/cetak');
        $rekap->assertOk()
            ->assertSee('DAFTAR GAJI BULANAN')
            ->assertSee('Periode November 2026')
            ->assertSee('Agus Prasetyo')
            ->assertSee('Rp 2.100.000')
            ->assertSee('Siti Aminah, S.E.')
            ->assertSee('H. Slamet Riyadi, S.Pd.')
            ->assertSee('Bendahara Koperasi')
            ->assertSee('Ketua Koperasi')
            ->assertSee('ttd-grid', false)
            ->assertSee('print-toolbar', false)
            ->assertSee('@bottom-right', false);
        $this->assertStringContainsString('KOPERASI DESA SUKAMAJU SEJAHTERA', strtoupper($rekap->getContent()));

        // Ekspor CSV rekap per periode.
        $csv = $this->actingAs($bendahara)->get('/penggajian/periode/'.$periode->id.'/rekap/ekspor');
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('content-type'));
        $isi = $csv->streamedContent();
        $this->assertStringContainsString('Nama', $isi);
        $this->assertStringContainsString('Gaji Bersih', $isi);
        $this->assertStringContainsString('Agus Prasetyo', $isi);
        $this->assertStringContainsString('2100000', $isi);
        $this->assertStringContainsString('Dibayar', $isi);
    }

    public function test_laporan_filter_rekap_unit_jabatan_total_tahunan_dan_cetak(): void
    {
        $bendahara = $this->pengguna('bendahara');

        $a = $this->buatPegawai(['nama' => 'Dewi Lestari', 'jabatan' => 'kasir', 'unit' => 'Kantor Pusat', 'gaji_pokok' => 2200000]);
        $this->tambahKomponen($a, 'bpjs_kesehatan', 100000);
        $b = $this->buatPegawai(['nama' => 'Andi Firmansyah', 'jabatan' => 'petugas_unit_usaha', 'unit' => 'Unit Usaha Toko', 'gaji_pokok' => 1800000]);
        $this->tambahKomponen($b, 'bpjs_kesehatan', 50000);

        // Periode November: final lalu dibayar.
        $nov = $this->buatPeriode(11, 2026);
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$nov->id.'/hitung')->assertRedirect();
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$nov->id.'/finalisasi')->assertRedirect();
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$nov->id.'/bayar-massal', [
            'tanggal' => '2026-11-29', 'metode' => 'transfer',
        ])->assertRedirect();

        // Tambah pegawai baru, lalu periode Desember hanya draf (tidak masuk laporan pengeluaran).
        $c = $this->buatPegawai(['nama' => 'Nur Aini', 'jabatan' => 'petugas_unit_usaha', 'unit' => 'Unit Usaha Toko', 'gaji_pokok' => 1750000]);
        $des = $this->buatPeriode(12, 2026);
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$des->id.'/hitung')->assertRedirect();

        $this->actingAs($bendahara)->get('/penggajian/laporan')->assertOk()
            ->assertSee('Laporan Penggajian')
            ->assertSee('Daftar Gaji per Periode')
            ->assertSee('Rekap per Unit')
            ->assertSee('Rekap per Jabatan')
            ->assertSee('Total Pengeluaran Gaji per Tahun')
            ->assertSee('November 2026')
            ->assertSee('Desember 2026')
            ->assertViewHas('ringkasan', function (array $r) {
                return $r['jumlah_item'] === 2
                    && abs($r['total_pendapatan'] - 4000000) < 0.01
                    && abs($r['total_potongan'] - 150000) < 0.01
                    && abs($r['gaji_bersih'] - 3850000) < 0.01;
            })
            ->assertViewHas('rekapUnit', function (array $rows) {
                $unit = collect($rows)->keyBy('nama');

                return $unit->has('Kantor Pusat') && $unit->has('Unit Usaha Toko')
                    && abs($unit['Kantor Pusat']['gaji_bersih'] - 2100000) < 0.01
                    && abs($unit['Unit Usaha Toko']['gaji_bersih'] - 1750000) < 0.01;
            })
            ->assertViewHas('rekapJabatan', function (array $rows) {
                $jabatan = collect($rows)->keyBy('nama');

                return $jabatan->has('Kasir') && $jabatan->has('Petugas Unit Usaha')
                    && abs($jabatan['Petugas Unit Usaha']['gaji_bersih'] - 1750000) < 0.01;
            })
            ->assertViewHas('perTahun', function ($rows) {
                $row = collect($rows)->firstWhere('tahun', 2026);

                return $row !== null
                    && $row['jumlah_periode'] === 1
                    && $row['jumlah_pegawai'] === 2
                    && abs($row['gaji_bersih'] - 3850000) < 0.01;
            })
            ->assertViewHas('daftarPeriode', fn ($rows) => $rows->count() === 2);

        // Filter unit dan status.
        $this->actingAs($bendahara)->get('/penggajian/laporan?unit=Unit+Usaha+Toko&tahun=2026')->assertOk()
            ->assertViewHas('ringkasan', fn (array $r) => $r['jumlah_item'] === 1 && abs($r['gaji_bersih'] - 1750000) < 0.01)
            ->assertViewHas('rekapUnit', fn (array $rows) => count($rows) === 1 && $rows[0]['nama'] === 'Unit Usaha Toko');

        $this->actingAs($bendahara)->get('/penggajian/laporan?status=draf')->assertOk()
            ->assertViewHas('ringkasan', fn (array $r) => $r['jumlah_item'] === 0 && $r['gaji_bersih'] == 0.0)
            ->assertViewHas('daftarPeriode', fn ($rows) => $rows->count() === 1 && $rows->first()->status === 'draf');

        // Cetak laporan berkop.
        $this->actingAs($bendahara)->get('/penggajian/laporan/cetak?tahun=2026&unit=Unit+Usaha+Toko')->assertOk()
            ->assertSee('LAPORAN PENGGAJIAN')
            ->assertSee('Rekap per Unit')
            ->assertSee('Rekap per Jabatan')
            ->assertSee('Total Pengeluaran Gaji per Tahun')
            ->assertSee('Andi Firmansyah')
            ->assertDontSee('Nur Aini')
            ->assertDontSee('Dewi Lestari')
            ->assertSee('Bendahara Koperasi')
            ->assertSee('Ketua Koperasi')
            ->assertSee('ttd-grid', false)
            ->assertSee('print-toolbar', false)
            ->assertSee('@bottom-right', false);
    }

    public function test_hak_akses_penggajian_sesuai_peran(): void
    {
        $admin = $this->pengguna('super_admin');
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $pengurus = $this->pengguna('pengurus');
        $kasir = $this->pengguna('kasir');
        $pengawas = $this->pengguna('pengawas');

        $pegawai = $this->buatPegawai(['nama' => 'Pegawai Akses', 'gaji_pokok' => 2000000]);
        $this->tambahKomponen($pegawai, 'bpjs_kesehatan', 100000);

        $periode = $this->buatPeriode(11, 2026);
        $this->actingAs($admin)->post('/penggajian/periode/'.$periode->id.'/hitung')->assertRedirect();
        $item = PayrollItem::where('payroll_period_id', $periode->id)->firstOrFail();
        $this->actingAs($admin)->post('/penggajian/periode/'.$periode->id.'/finalisasi')->assertRedirect();

        // Super admin dan bendahara: kelola penuh.
        foreach ([$admin, $bendahara] as $pengelola) {
            $this->actingAs($pengelola)->get('/penggajian/pegawai')->assertOk();
            $this->actingAs($pengelola)->get('/penggajian/pegawai/baru')->assertOk();
            $this->actingAs($pengelola)->get('/penggajian/pegawai/'.$pegawai->id.'/gaji')->assertOk();
            $this->actingAs($pengelola)->get('/penggajian/komponen')->assertOk();
            $this->actingAs($pengelola)->get('/penggajian/periode')->assertOk();
            $this->actingAs($pengelola)->get('/penggajian/periode/baru')->assertOk();
            $this->actingAs($pengelola)->get('/penggajian/periode/'.$periode->id)->assertOk();
            $this->actingAs($pengelola)->get('/penggajian/laporan')->assertOk();
            $this->actingAs($pengelola)->get('/pengaturan/penggajian')->assertOk();
            $this->actingAs($pengelola)->get('/dasbor')->assertOk()->assertSee('Penggajian');
            $this->actingAs($pengelola)->post('/penggajian/komponen', [
                'nama' => 'Komponen '.$pengelola->role, 'jenis' => 'potongan', 'nominal_default' => 10000, 'aktif' => '1',
            ])->assertRedirect(route('payroll.components.index'));
        }

        // Ketua: lihat semua dan cetak, tanpa kelola.
        $this->actingAs($ketua)->get('/penggajian/pegawai')->assertOk();
        $this->actingAs($ketua)->get('/penggajian/pegawai/'.$pegawai->id)->assertOk();
        $this->actingAs($ketua)->get('/penggajian/komponen')->assertOk();
        $this->actingAs($ketua)->get('/penggajian/periode')->assertOk();
        $this->actingAs($ketua)->get('/penggajian/periode/'.$periode->id)->assertOk();
        $this->actingAs($ketua)->get('/penggajian/periode/'.$periode->id.'/item/'.$item->id.'/slip')->assertOk();
        $this->actingAs($ketua)->get('/penggajian/periode/'.$periode->id.'/rekap/cetak')->assertOk();
        $this->actingAs($ketua)->get('/penggajian/periode/'.$periode->id.'/rekap/ekspor')->assertOk();
        $this->actingAs($ketua)->get('/penggajian/laporan')->assertOk();
        $this->actingAs($ketua)->get('/penggajian/laporan/cetak')->assertOk();
        $this->actingAs($ketua)->get('/dasbor')->assertOk()->assertSee('Penggajian');

        $this->actingAs($ketua)->get('/penggajian/pegawai/baru')->assertForbidden();
        $this->actingAs($ketua)->post('/penggajian/pegawai', $this->dataPegawai(['nama' => 'Ditolak Ketua']))->assertForbidden();
        $this->actingAs($ketua)->get('/penggajian/pegawai/'.$pegawai->id.'/ubah')->assertForbidden();
        $this->actingAs($ketua)->put('/penggajian/pegawai/'.$pegawai->id, $this->dataPegawai())->assertForbidden();
        $this->actingAs($ketua)->delete('/penggajian/pegawai/'.$pegawai->id)->assertForbidden();
        $this->actingAs($ketua)->get('/penggajian/pegawai/'.$pegawai->id.'/gaji')->assertForbidden();
        $this->actingAs($ketua)->put('/penggajian/pegawai/'.$pegawai->id.'/gaji', ['gaji_pokok' => 100])->assertForbidden();
        $this->actingAs($ketua)->post('/penggajian/komponen', ['nama' => 'Ditolak', 'jenis' => 'potongan'])->assertForbidden();
        $this->actingAs($ketua)->get('/penggajian/periode/baru')->assertForbidden();
        $this->actingAs($ketua)->post('/penggajian/periode', ['bulan' => 12, 'tahun' => 2026])->assertForbidden();
        $this->actingAs($ketua)->post('/penggajian/periode/'.$periode->id.'/hitung')->assertForbidden();
        $this->actingAs($ketua)->post('/penggajian/periode/'.$periode->id.'/finalisasi')->assertForbidden();
        $this->actingAs($ketua)->post('/penggajian/periode/'.$periode->id.'/item/'.$item->id.'/bayar', [
            'tanggal' => '2026-11-29', 'metode' => 'tunai',
        ])->assertForbidden();
        $this->actingAs($ketua)->post('/penggajian/periode/'.$periode->id.'/bayar-massal', [
            'tanggal' => '2026-11-29', 'metode' => 'tunai',
        ])->assertForbidden();
        $this->actingAs($ketua)->delete('/penggajian/periode/'.$periode->id)->assertForbidden();
        $this->actingAs($ketua)->get('/pengaturan/penggajian')->assertForbidden();
        $this->actingAs($ketua)->put('/pengaturan/penggajian', $this->dataPengaturanGaji())->assertForbidden();

        // Pengurus, kasir, pengawas: lihat rekap/cetak tanpa kelola.
        foreach ([$pengurus, $kasir, $pengawas] as $pembaca) {
            $this->actingAs($pembaca)->get('/penggajian/pegawai')->assertOk();
            $this->actingAs($pembaca)->get('/penggajian/pegawai/'.$pegawai->id)->assertOk();
            $this->actingAs($pembaca)->get('/penggajian/komponen')->assertOk();
            $this->actingAs($pembaca)->get('/penggajian/periode')->assertOk();
            $this->actingAs($pembaca)->get('/penggajian/periode/'.$periode->id)->assertOk();
            $this->actingAs($pembaca)->get('/penggajian/periode/'.$periode->id.'/item/'.$item->id.'/slip')->assertOk();
            $this->actingAs($pembaca)->get('/penggajian/periode/'.$periode->id.'/rekap/cetak')->assertOk();
            $this->actingAs($pembaca)->get('/penggajian/periode/'.$periode->id.'/rekap/ekspor')->assertOk();
            $this->actingAs($pembaca)->get('/penggajian/laporan')->assertOk();
            $this->actingAs($pembaca)->get('/penggajian/laporan/cetak')->assertOk();
            $this->actingAs($pembaca)->get('/dasbor')->assertOk()->assertSee('Penggajian');

            $this->actingAs($pembaca)->get('/penggajian/pegawai/baru')->assertForbidden();
            $this->actingAs($pembaca)->post('/penggajian/pegawai', $this->dataPegawai(['nama' => 'Ditolak '.$pembaca->role]))->assertForbidden();
            $this->actingAs($pembaca)->get('/penggajian/pegawai/'.$pegawai->id.'/gaji')->assertForbidden();
            $this->actingAs($pembaca)->put('/penggajian/pegawai/'.$pegawai->id.'/gaji', ['gaji_pokok' => 100])->assertForbidden();
            $this->actingAs($pembaca)->post('/penggajian/komponen', ['nama' => 'Ditolak', 'jenis' => 'potongan'])->assertForbidden();
            $this->actingAs($pembaca)->get('/penggajian/periode/baru')->assertForbidden();
            $this->actingAs($pembaca)->post('/penggajian/periode', ['bulan' => 12, 'tahun' => 2026])->assertForbidden();
            $this->actingAs($pembaca)->post('/penggajian/periode/'.$periode->id.'/hitung')->assertForbidden();
            $this->actingAs($pembaca)->post('/penggajian/periode/'.$periode->id.'/finalisasi')->assertForbidden();
            $this->actingAs($pembaca)->post('/penggajian/periode/'.$periode->id.'/item/'.$item->id.'/bayar', [
                'tanggal' => '2026-11-29', 'metode' => 'tunai',
            ])->assertForbidden();
            $this->actingAs($pembaca)->get('/pengaturan/penggajian')->assertForbidden();
            $this->actingAs($pembaca)->put('/pengaturan/penggajian', $this->dataPengaturanGaji())->assertForbidden();
        }

        // Tamu diarahkan ke halaman masuk.
        auth()->logout();
        $this->get('/penggajian/pegawai')->assertRedirect(route('login'));
        $this->get('/penggajian/periode')->assertRedirect(route('login'));
        $this->get('/pengaturan/penggajian')->assertRedirect(route('login'));
    }

    public function test_seeder_penggajian_demo(): void
    {
        $this->pengguna('super_admin', ['username' => 'admin', 'name' => 'Administrator Sistem']);
        $this->pengguna('ketua', ['username' => 'ketua', 'name' => 'H. Slamet Riyadi']);
        $this->pengguna('bendahara', ['username' => 'bendahara', 'name' => 'Siti Aminah']);
        $this->pengguna('pengurus', ['username' => 'pengurus', 'name' => 'Budi Santoso']);
        $this->pengguna('kasir', ['username' => 'kasir', 'name' => 'Dewi Lestari']);
        $this->pengguna('pengawas', ['username' => 'pengawas', 'name' => 'Hj. Endang Wahyuni']);

        $this->seed(PayrollSeeder::class);

        $this->assertSame(10, Employee::count());
        $this->assertSame(1, Employee::where('jabatan', 'ketua')->count());
        $this->assertSame(1, Employee::where('jabatan', 'bendahara')->count());
        $this->assertSame(1, Employee::where('jabatan', 'manager')->count());
        $this->assertSame(2, Employee::where('jabatan', 'kasir')->count());
        $this->assertSame(3, Employee::where('jabatan', 'karyawan')->count());
        $this->assertSame(2, Employee::where('jabatan', 'petugas_unit_usaha')->count());
        $this->assertSame(4, Employee::whereNotNull('user_id')->count());
        $this->assertSame(6, Employee::whereNull('user_id')->count());

        $this->assertSame(3, PayrollPeriod::count());
        $this->assertSame(1, PayrollPeriod::where('status', 'dibayar')->count());
        $this->assertSame(1, PayrollPeriod::where('status', 'final')->count());
        $this->assertSame(1, PayrollPeriod::where('status', 'draf')->count());
        $this->assertTrue(PayrollItem::where('total_potongan', '>', 0)->exists());
        $this->assertTrue(EmployeeComponent::where('nama', 'Honor Rapat')->exists());
        $this->assertTrue(EmployeeComponent::where('nama', 'Lembur')->exists());
        $this->assertTrue(EmployeeComponent::where('jenis', 'potongan')->exists());
        $this->assertTrue(PayrollItem::where('total_tunjangan_tidak_tetap', '>', 0)->exists());
        $this->assertTrue(PayrollItem::where('total_potongan', '>', 0)->exists());

        $dibayar = PayrollPeriod::where('status', 'dibayar')->firstOrFail();
        $this->assertSame(PayrollItem::where('payroll_period_id', $dibayar->id)->count(), PayrollPayment::where('payroll_period_id', $dibayar->id)->count());
        $this->assertSame(0, PayrollItem::where('payroll_period_id', $dibayar->id)->where('dibayar', false)->count());
        $final = PayrollPeriod::where('status', 'final')->firstOrFail();
        $this->assertSame(0, PayrollPayment::where('payroll_period_id', $final->id)->count());
        $draf = PayrollPeriod::where('status', 'draf')->firstOrFail();
        $this->assertGreaterThan(0, PayrollItem::where('payroll_period_id', $draf->id)->count());

        $this->assertGreaterThanOrEqual(1, Journal::where('sumber', 'penggajian')->count());
        foreach (Journal::with('lines')->where('sumber', 'penggajian')->get() as $jurnal) {
            $this->assertGreaterThan(0, $jurnal->totalDebit());
            $this->assertEquals($jurnal->totalDebit(), $jurnal->totalKredit());
        }

        // Jalankan ulang seeder: tidak menggandakan data.
        $jumlahPegawai = Employee::count();
        $jumlahPeriode = PayrollPeriod::count();
        $jumlahJurnal = Journal::where('sumber', 'penggajian')->count();
        $this->seed(PayrollSeeder::class);
        $this->assertSame($jumlahPegawai, Employee::count());
        $this->assertSame($jumlahPeriode, PayrollPeriod::count());
        $this->assertSame($jumlahJurnal, Journal::where('sumber', 'penggajian')->count());
    }

    public function test_pegawai_dengan_riwayat_penggajian_tidak_dapat_dihapus(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $pegawai = $this->buatPegawai(['nama' => 'Pegawai Terkunci']);
        $periode = $this->buatPeriode(11, 2026);
        $this->actingAs($bendahara)->post('/penggajian/periode/'.$periode->id.'/hitung')->assertRedirect();

        $this->actingAs($bendahara)->delete('/penggajian/pegawai/'.$pegawai->id)->assertSessionHasErrors('pegawai');
        $this->assertDatabaseHas('employees', ['id' => $pegawai->id]);
        $this->actingAs($bendahara)->put('/penggajian/pegawai/'.$pegawai->id, $this->dataPegawai([
            'nama' => 'Pegawai Terkunci', 'status' => 'nonaktif',
        ]))->assertRedirect();
        $this->assertSame('nonaktif', $pegawai->fresh()->status);
        $this->assertNotNull(User::find($bendahara->id));
    }
}
