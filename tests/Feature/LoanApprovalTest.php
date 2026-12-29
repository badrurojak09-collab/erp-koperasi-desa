<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Services\LoanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LoanApprovalTest extends TestCase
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
     * @return array<string, mixed>
     */
    protected function dataPengajuan(int $memberId, array $ubah = []): array
    {
        return array_merge([
            'member_id' => $memberId,
            'pokok' => 1200000,
            'tenor_bulan' => 12,
            'jenis_bunga' => 'flat',
            'bunga_persen' => 12,
            'tanggal_pengajuan' => '2026-03-01',
            'tujuan' => 'Modal usaha',
        ], $ubah);
    }

    public function test_alur_lengkap_pengajuan_diperiksa_disetujui_dan_jadwal_dibuat(): void
    {
        Carbon::setTestNow('2026-03-10 08:00:00');
        $kasir = $this->pengguna('kasir');
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $anggota = $this->anggota(['nama' => 'Bambang Sutrisno']);

        $this->actingAs($kasir)->post('/pinjaman', $this->dataPengajuan($anggota->id))->assertRedirect();
        $pinjaman = Loan::firstOrFail();

        // 1) Diajukan: ketua belum boleh menyetujui sebelum bendahara memeriksa.
        $this->assertSame('diajukan', $pinjaman->status);
        $this->actingAs($ketua)
            ->from('/pinjaman/'.$pinjaman->id)
            ->post('/pinjaman/'.$pinjaman->id.'/setujui', ['tanggal_mulai' => '2026-03-15'])
            ->assertRedirect('/pinjaman/'.$pinjaman->id)
            ->assertSessionHasErrors('umum');
        $this->assertSame('diajukan', $pinjaman->fresh()->status);

        // 2) Bendahara memeriksa.
        $this->actingAs($bendahara)
            ->get('/pinjaman/'.$pinjaman->id)
            ->assertOk()
            ->assertSee('Pemeriksaan Bendahara')
            ->assertSee('Periksa &amp; Teruskan ke Ketua', false);

        $this->actingAs($bendahara)
            ->post('/pinjaman/'.$pinjaman->id.'/periksa', ['catatan_pemeriksaan' => 'Data dan agunan sudah sesuai.'])
            ->assertRedirect(route('loans.show', $pinjaman));

        $pinjaman->refresh();
        $this->assertSame('diperiksa', $pinjaman->status);
        $this->assertSame($bendahara->id, $pinjaman->diperiksa_oleh);
        $this->assertNotNull($pinjaman->diperiksa_at);
        $this->assertSame('Data dan agunan sudah sesuai.', $pinjaman->catatan_pemeriksaan);
        $this->assertSame(0, $pinjaman->installments()->count());

        // Bendahara tidak boleh memeriksa dua kali.
        $this->actingAs($bendahara)
            ->from('/pinjaman/'.$pinjaman->id)
            ->post('/pinjaman/'.$pinjaman->id.'/periksa')
            ->assertRedirect('/pinjaman/'.$pinjaman->id)
            ->assertSessionHasErrors('umum');

        // 3) Ketua menyetujui dan memilih tanggal mulai.
        $this->actingAs($ketua)
            ->get('/pinjaman/'.$pinjaman->id)
            ->assertOk()
            ->assertSee('Keputusan Pengajuan')
            ->assertSee('Setujui &amp; Buat Jadwal', false);

        $this->actingAs($ketua)
            ->post('/pinjaman/'.$pinjaman->id.'/setujui', [
                'tanggal_mulai' => '2026-03-15',
                'catatan' => 'Disetujui untuk modal usaha.',
            ])
            ->assertRedirect(route('loans.show', $pinjaman));

        $pinjaman->refresh();
        $this->assertSame('berjalan', $pinjaman->status);
        $this->assertSame($ketua->id, $pinjaman->disetujui_oleh);
        $this->assertNotNull($pinjaman->disetujui_at);
        $this->assertSame('2026-03-15', $pinjaman->tanggal_mulai->toDateString());
        $this->assertSame('2026-03-15', $pinjaman->tanggal_akad->toDateString());
        $this->assertEqualsWithDelta(1200000, (float) $pinjaman->sisa_pokok, 0.01);
        $this->assertEqualsWithDelta(144000, (float) $pinjaman->total_bunga, 0.01);
        $this->assertEqualsWithDelta(1344000, (float) $pinjaman->total_bayar, 0.01);

        $jadwal = $pinjaman->installments()->get();
        $this->assertCount(12, $jadwal);
        $this->assertSame(1, $jadwal[0]->ke);
        $this->assertSame('2026-04-15', $jadwal[0]->tanggal_jatuh_tempo->toDateString());
        $this->assertSame('2027-03-15', $jadwal[11]->tanggal_jatuh_tempo->toDateString());
        $this->assertEqualsWithDelta(100000, (float) $jadwal[0]->pokok, 0.01);
        $this->assertEqualsWithDelta(12000, (float) $jadwal[0]->bunga, 0.01);
        $this->assertEqualsWithDelta(112000, (float) $jadwal[0]->total, 0.01);
        $this->assertSame('belum', $jadwal[0]->status);
        $this->assertEqualsWithDelta(1200000, (float) $jadwal->sum('pokok'), 0.01);
        $this->assertEqualsWithDelta(144000, (float) $jadwal->sum('bunga'), 0.01);

        // Semua langkah tercatat di log aktivitas.
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ajukan_pinjaman', 'user_id' => $kasir->id]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'periksa_pinjaman', 'user_id' => $bendahara->id]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'setujui_pinjaman', 'user_id' => $ketua->id]);

        // Halaman detail menampilkan jadwal dan status.
        $this->actingAs($bendahara)
            ->get('/pinjaman/'.$pinjaman->id)
            ->assertOk()
            ->assertSee('Jadwal Angsuran')
            ->assertSee('15 April 2026')
            ->assertSee('Berjalan')
            ->assertSee('Riwayat Pembayaran');

        // Tidak bisa disetujui ulang.
        $this->actingAs($ketua)
            ->from('/pinjaman/'.$pinjaman->id)
            ->post('/pinjaman/'.$pinjaman->id.'/setujui', ['tanggal_mulai' => '2026-03-20'])
            ->assertRedirect('/pinjaman/'.$pinjaman->id)
            ->assertSessionHasErrors('umum');
        $this->assertSame(12, LoanInstallment::where('loan_id', $pinjaman->id)->count());
    }

    public function test_jadwal_bunga_efektif_menurun_dan_jumlah_pokok_pas(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $anggota = $this->anggota();

        $pinjaman = $this->layanan()->ajukan([
            'member_id' => $anggota->id, 'pokok' => 1200000, 'tenor_bulan' => 12,
            'jenis_bunga' => 'efektif', 'bunga_persen' => 12,
            'tanggal_pengajuan' => '2026-03-01', 'tujuan' => 'Modal usaha',
        ], $bendahara->id);
        $pinjaman = $this->layanan()->periksa($pinjaman, $bendahara->id);
        $pinjaman = $this->layanan()->setujui($pinjaman, '2026-03-15', $ketua->id);

        $jadwal = $pinjaman->installments()->get();
        $this->assertCount(12, $jadwal);

        // Bunga menurun: baris pertama 12.000, baris terakhir lebih kecil.
        $this->assertEqualsWithDelta(12000, (float) $jadwal[0]->bunga, 0.01);
        $this->assertGreaterThan((float) $jadwal[11]->bunga, (float) $jadwal[0]->bunga);
        $this->assertEqualsWithDelta(1200000, (float) $jadwal->sum('pokok'), 0.01);

        $totalBayar = 0.0;
        foreach ($jadwal as $ins) {
            $this->assertEqualsWithDelta((float) $ins->pokok + (float) $ins->bunga, (float) $ins->total, 0.01);
            $totalBayar += (float) $ins->total;
        }
        $this->assertEqualsWithDelta($totalBayar, (float) $pinjaman->total_bayar, 0.01);
        $this->assertLessThan(144000, (float) $pinjaman->total_bunga);
        $this->assertEqualsWithDelta(1200000, (float) $pinjaman->sisa_pokok, 0.01);
    }

    public function test_ketua_menolak_pengajuan_dengan_alasan(): void
    {
        Carbon::setTestNow('2026-03-10 08:00:00');
        $kasir = $this->pengguna('kasir');
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $anggota = $this->anggota(['nama' => 'Dewi Lestari']);

        $this->actingAs($kasir)->post('/pinjaman', $this->dataPengajuan($anggota->id, ['tujuan' => 'Membeli mobil']))->assertRedirect();
        $pinjaman = Loan::firstOrFail();

        $this->actingAs($bendahara)->post('/pinjaman/'.$pinjaman->id.'/periksa')->assertRedirect(route('loans.show', $pinjaman));

        // Alasan wajib diisi.
        $this->actingAs($ketua)
            ->from('/pinjaman/'.$pinjaman->id)
            ->post('/pinjaman/'.$pinjaman->id.'/tolak', ['alasan' => ''])
            ->assertRedirect('/pinjaman/'.$pinjaman->id)
            ->assertSessionHasErrors('alasan');
        $this->assertSame('diperiksa', $pinjaman->fresh()->status);

        $this->actingAs($ketua)
            ->post('/pinjaman/'.$pinjaman->id.'/tolak', ['alasan' => 'Kemampuan angsuran belum memadai.'])
            ->assertRedirect(route('loans.show', $pinjaman));

        $pinjaman->refresh();
        $this->assertSame('ditolak', $pinjaman->status);
        $this->assertSame('Kemampuan angsuran belum memadai.', $pinjaman->alasan_penolakan);
        $this->assertSame($ketua->id, $pinjaman->diputuskan_oleh);
        $this->assertNotNull($pinjaman->diputuskan_at);
        $this->assertSame(0, $pinjaman->installments()->count());
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tolak_pinjaman', 'user_id' => $ketua->id]);

        $this->actingAs($bendahara)
            ->get('/pinjaman/'.$pinjaman->id)
            ->assertOk()
            ->assertSee('Pengajuan ditolak')
            ->assertSee('Kemampuan angsuran belum memadai.');

        // Setelah ditolak, tidak bisa diperiksa atau disetujui.
        $this->actingAs($bendahara)
            ->from('/pinjaman/'.$pinjaman->id)
            ->post('/pinjaman/'.$pinjaman->id.'/periksa')
            ->assertSessionHasErrors('umum');
        $this->actingAs($ketua)
            ->from('/pinjaman/'.$pinjaman->id)
            ->post('/pinjaman/'.$pinjaman->id.'/setujui', ['tanggal_mulai' => '2026-03-20'])
            ->assertSessionHasErrors('umum');
        $this->assertSame('ditolak', $pinjaman->fresh()->status);
    }

    public function test_hak_akses_berjenjang_sesuai_peran(): void
    {
        $kasir = $this->pengguna('kasir');
        $pengurus = $this->pengguna('pengurus');
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $pengawas = $this->pengguna('pengawas');
        $admin = $this->pengguna('super_admin');
        $anggota = $this->anggota();

        $pinjaman = $this->layanan()->ajukan($this->dataPengajuan($anggota->id), $kasir->id);

        // Pengawas hanya boleh melihat.
        $this->actingAs($pengawas)->get('/pinjaman')->assertOk();
        $this->actingAs($pengawas)->get('/pinjaman/angsuran')->assertOk();
        $this->actingAs($pengawas)->get('/pinjaman/'.$pinjaman->id)->assertOk();
        $this->actingAs($pengawas)->get('/pinjaman/'.$pinjaman->id.'/kartu')->assertOk();
        $this->actingAs($pengawas)->get('/pinjaman/ajukan')->assertForbidden();
        $this->actingAs($pengawas)->post('/pinjaman', $this->dataPengajuan($anggota->id))->assertForbidden();
        $this->actingAs($pengawas)->post('/pinjaman/'.$pinjaman->id.'/periksa')->assertForbidden();
        $this->actingAs($pengawas)->post('/pinjaman/'.$pinjaman->id.'/setujui', ['tanggal_mulai' => '2026-03-15'])->assertForbidden();
        $this->actingAs($pengawas)->post('/pinjaman/'.$pinjaman->id.'/tolak', ['alasan' => 'Tidak setuju'])->assertForbidden();

        // Kasir dan pengurus boleh mengajukan, tetapi tidak memeriksa/menyetujui.
        $this->actingAs($kasir)->get('/pinjaman/ajukan')->assertOk();
        $this->actingAs($pengurus)->get('/pinjaman/ajukan')->assertOk();
        $this->actingAs($kasir)->post('/pinjaman/'.$pinjaman->id.'/periksa')->assertForbidden();
        $this->actingAs($kasir)->post('/pinjaman/'.$pinjaman->id.'/setujui', ['tanggal_mulai' => '2026-03-15'])->assertForbidden();
        $this->actingAs($pengurus)->post('/pinjaman/'.$pinjaman->id.'/periksa')->assertForbidden();

        // Bendahara boleh memeriksa, tidak boleh menyetujui/menolak.
        $this->actingAs($bendahara)->post('/pinjaman/'.$pinjaman->id.'/periksa')->assertRedirect(route('loans.show', $pinjaman));
        $this->actingAs($bendahara)->post('/pinjaman/'.$pinjaman->id.'/setujui', ['tanggal_mulai' => '2026-03-15'])->assertForbidden();
        $this->actingAs($bendahara)->post('/pinjaman/'.$pinjaman->id.'/tolak', ['alasan' => 'Tidak setuju'])->assertForbidden();

        // Ketua boleh menyetujui/menolak, tidak boleh memeriksa atau mengajukan.
        $this->actingAs($ketua)->get('/pinjaman/ajukan')->assertForbidden();
        $this->actingAs($ketua)->post('/pinjaman/'.$pinjaman->id.'/periksa')->assertForbidden();
        $this->actingAs($ketua)->post('/pinjaman/'.$pinjaman->id.'/setujui', ['tanggal_mulai' => '2026-03-15'])->assertRedirect(route('loans.show', $pinjaman));
        $this->assertSame('berjalan', $pinjaman->fresh()->status);

        // Super admin boleh semua: ajukan, setujui langsung dari diajukan, tolak langsung.
        $this->actingAs($admin)->get('/pinjaman/ajukan')->assertOk();
        $this->actingAs($admin)->post('/pinjaman', $this->dataPengajuan($anggota->id))->assertRedirect();
        $langsung = Loan::where('status', 'diajukan')->latest('id')->firstOrFail();
        $this->actingAs($admin)->post('/pinjaman/'.$langsung->id.'/setujui', ['tanggal_mulai' => '2026-04-01'])->assertRedirect(route('loans.show', $langsung));
        $this->assertSame('berjalan', $langsung->fresh()->status);
        $this->assertSame(12, $langsung->installments()->count());

        $this->actingAs($admin)->post('/pinjaman', $this->dataPengajuan($anggota->id))->assertRedirect();
        $tolakLangsung = Loan::where('status', 'diajukan')->latest('id')->firstOrFail();
        $this->actingAs($admin)->post('/pinjaman/'.$tolakLangsung->id.'/tolak', ['alasan' => 'Ditolak super admin.'])->assertRedirect(route('loans.show', $tolakLangsung));
        $this->assertSame('ditolak', $tolakLangsung->fresh()->status);

        // Semua peran boleh melihat halaman daftar dan detail.
        foreach ([$kasir, $pengurus, $bendahara, $ketua, $pengawas, $admin] as $orang) {
            $this->actingAs($orang)->get('/pinjaman')->assertOk();
            $this->actingAs($orang)->get('/pinjaman/'.$pinjaman->id)->assertOk();
        }

        // Modul placeholder pinjaman sudah tidak ada.
        $this->actingAs($kasir)->get('/modul/pinjaman')->assertNotFound();
    }

    public function test_setujui_wajib_tanggal_mulai_yang_valid(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');
        $anggota = $this->anggota();

        $pinjaman = $this->layanan()->periksa(
            $this->layanan()->ajukan($this->dataPengajuan($anggota->id), $bendahara->id),
            $bendahara->id
        );

        $this->actingAs($ketua)
            ->from('/pinjaman/'.$pinjaman->id)
            ->post('/pinjaman/'.$pinjaman->id.'/setujui', ['tanggal_mulai' => ''])
            ->assertRedirect('/pinjaman/'.$pinjaman->id)
            ->assertSessionHasErrors('tanggal_mulai');

        $this->assertSame('diperiksa', $pinjaman->fresh()->status);
        $this->assertSame(0, $pinjaman->installments()->count());
    }
}
