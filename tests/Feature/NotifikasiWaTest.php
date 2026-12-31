<?php

namespace Tests\Feature;

use App\Models\LoanInstallment;
use App\Models\WaMessage;
use App\Services\LoanService;
use App\Services\NotifikasiService;
use App\Services\PenutupanService;
use App\Services\SavingsService;
use App\Support\Pengaturan;
use Database\Seeders\AccountingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class NotifikasiWaTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_normalisasi_nomor_render_template_dan_tautan_wa_me(): void
    {
        $this->assertSame('6281234567890', NotifikasiService::normalisasiNomor('0812-3456-7890'));
        $this->assertSame('6281234567890', NotifikasiService::normalisasiNomor('+62 812 3456 7890'));
        $this->assertSame('6281234567', NotifikasiService::normalisasiNomor('81234567'));
        $this->assertSame('', NotifikasiService::normalisasiNomor(null));
        $this->assertSame('', NotifikasiService::normalisasiNomor('abc'));

        Pengaturan::set('nama_koperasi', 'Koperasi Uji');
        $layanan = app(NotifikasiService::class);
        $hasil = $layanan->renderTemplate(
            'Halo {nama} ({nomor}), jumlah {jumlah} tanggal {tanggal}, sisa {sisa}. — {nama_koperasi}',
            ['nama' => 'Budi & <b>Ani</b>', 'nomor' => 'ANG-2026-0001', 'jumlah' => 'Rp 100.000', 'tanggal' => '01 Mei 2026', 'sisa' => 'Rp 900.000'],
        );
        $this->assertStringContainsString('Halo Budi & Ani (ANG-2026-0001)', $hasil);
        $this->assertStringNotContainsString('<b>', $hasil);
        $this->assertStringContainsString('Koperasi Uji', $hasil);

        // Placeholder yang tidak dikenal dan nilai dengan % atau backreference tidak merusak hasil.
        $aman = $layanan->renderTemplate('Nilai {nama} dan {tidak_ada} 100% $1 \\0', ['nama' => '$1 %s \\0']);
        $this->assertStringContainsString('Nilai $1 %s \0 dan {tidak_ada} 100% $1 \0', $aman);

        $tautan = $layanan->tautanWhatsApp('0812-3456-7890', 'Halo & selamat datang 100%');
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $tautan);
        $this->assertStringContainsString('Halo%20%26%20selamat%20datang%20100%25', $tautan);
    }

    public function test_pengaturan_whatsapp_menyimpan_template_dan_hak_akses(): void
    {
        $superAdmin = $this->pengguna('super_admin');
        $ketua = $this->pengguna('ketua');
        $bendahara = $this->pengguna('bendahara');
        $kasir = $this->pengguna('kasir');
        $pengawas = $this->pengguna('pengawas');

        foreach ([$superAdmin, $ketua, $bendahara] as $boleh) {
            $this->actingAs($boleh)->get('/pengaturan/whatsapp')->assertOk()->assertSee('Pengaturan WhatsApp');
        }
        foreach ([$kasir, $pengawas] as $tidakBoleh) {
            $this->actingAs($tidakBoleh)->get('/pengaturan/whatsapp')->assertForbidden();
            $this->actingAs($tidakBoleh)->put('/pengaturan/whatsapp', [])->assertForbidden();
        }

        $data = ['wa_nomor_koperasi' => '0812-1111-2222'];
        foreach (array_keys(NotifikasiService::daftarJenis()) as $jenis) {
            $data['wa_template_'.$jenis] = 'Template '.$jenis.' untuk {nama} ({nomor}) sebesar {jumlah} tanggal {tanggal} sisa {sisa} oleh {nama_koperasi}.';
            $data['wa_aktif_'.$jenis] = '1';
        }
        unset($data['wa_aktif_penarikan']);
        $data['wa_template_penarikan'] = 'Penarikan {jumlah} untuk {nama}. Sisa {sisa}.';

        $this->actingAs($bendahara)->put('/pengaturan/whatsapp', $data)->assertRedirect(route('settings.wa.index'))->assertSessionHas('status');

        $this->assertSame('0812-1111-2222', Pengaturan::get('wa_nomor_koperasi'));
        $this->assertSame('Penarikan {jumlah} untuk {nama}. Sisa {sisa}.', Pengaturan::get('wa_template_penarikan'));
        $this->assertSame('0', Pengaturan::get('wa_aktif_penarikan'));
        $this->assertSame('1', Pengaturan::get('wa_aktif_simpanan_masuk'));
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ubah_wa', 'user_id' => $bendahara->id]);

        // Template kosong ditolak.
        $this->actingAs($bendahara)->from('/pengaturan/whatsapp')->put('/pengaturan/whatsapp', array_merge($data, [
            'wa_template_simpanan_masuk' => '   ',
        ]))->assertSessionHasErrors('wa_template_simpanan_masuk');
    }

    public function test_pesan_otomatis_dibuat_per_kejadian_dan_terdeduplikasi(): void
    {
        Carbon::setTestNow('2026-05-01 08:00:00');
        $this->seed(AccountingSeeder::class);
        $bendahara = $this->pengguna('bendahara');
        $kasir = $this->pengguna('kasir');
        $ketua = $this->pengguna('ketua');
        $anggota = $this->anggota(['nama' => 'Siti Aminah', 'no_hp' => '0812-3333-4444']);
        $anggotaTanpaHp = $this->anggota(['nama' => 'Tanpa HP', 'no_hp' => '']);
        $layanan = app(NotifikasiService::class);

        // Simpanan masuk (pokok + sukarela) dan penarikan.
        $simpanan = app(SavingsService::class);
        $simpanan->catat(['member_id' => $anggota->id, 'jenis' => 'pokok', 'jumlah' => 100000, 'tanggal' => '2026-05-01'], $kasir->id);
        $simpanan->catat(['member_id' => $anggota->id, 'jenis' => 'sukarela', 'jumlah' => 200000, 'tanggal' => '2026-05-01'], $kasir->id);
        $trxTarik = $simpanan->catat(['member_id' => $anggota->id, 'jenis' => 'penarikan', 'jumlah' => 50000, 'tanggal' => '2026-05-02'], $kasir->id);
        $simpanan->catat(['member_id' => $anggotaTanpaHp->id, 'jenis' => 'sukarela', 'jumlah' => 10000, 'tanggal' => '2026-05-01'], $kasir->id);

        $this->assertSame(2, WaMessage::where('jenis', 'simpanan_masuk')->count());
        $this->assertSame(1, WaMessage::where('jenis', 'penarikan')->count());
        $this->assertSame(0, WaMessage::where('member_id', $anggotaTanpaHp->id)->count());

        $pesan = WaMessage::where('jenis', 'simpanan_masuk')->firstOrFail();
        $this->assertSame('6281233334444', $pesan->nomor_tujuan);
        $this->assertSame('Siti Aminah', $pesan->nama_penerima);
        $this->assertStringContainsString('Siti Aminah', $pesan->pesan);
        $this->assertStringContainsString('ANG-', $pesan->pesan);
        $this->assertSame('antre', $pesan->status);
        $this->assertNotNull($pesan->referensi);

        $pesanTarik = WaMessage::where('jenis', 'penarikan')->firstOrFail();
        $this->assertStringContainsString('50.000', $pesanTarik->pesan);
        $this->assertSame($trxTarik->nomor_transaksi, $pesanTarik->referensi);

        // Pinjaman disetujui.
        $pinjaman = app(LoanService::class)->ajukan([
            'member_id' => $anggota->id, 'pokok' => 1200000, 'tenor_bulan' => 12,
            'jenis_bunga' => 'flat', 'bunga_persen' => 12,
            'tanggal_pengajuan' => '2026-04-01', 'tujuan' => 'Modal usaha',
        ], $kasir->id);
        app(LoanService::class)->periksa($pinjaman, $bendahara->id);
        $pinjaman = app(LoanService::class)->setujui($pinjaman, '2026-05-01', $ketua->id);
        $this->assertSame(1, WaMessage::where('jenis', 'pinjaman_disetujui')->count());

        // Angsuran diterima.
        $ins = $pinjaman->installments()->orderBy('ke')->firstOrFail();
        app(LoanService::class)->catatPembayaran($pinjaman, [
            'jenis' => 'angsuran', 'tanggal_bayar' => '2026-05-01', 'jumlah' => (float) $ins->total,
        ], $bendahara->id);
        $this->assertSame(1, WaMessage::where('jenis', 'angsuran_diterima')->count());

        // Penutupan simpanan (anggota tanpa pinjaman).
        $anggotaKeluar = $this->anggota(['nama' => 'Anggota Keluar']);
        app(SavingsService::class)->catat(['member_id' => $anggotaKeluar->id, 'jenis' => 'pokok', 'jumlah' => 100000, 'tanggal' => '2026-05-01'], $kasir->id);
        app(PenutupanService::class)->tutup($anggotaKeluar, [
            'tanggal' => '2026-05-02', 'metode' => 'tunai', 'alasan' => 'Pindah domisili keluar desa',
        ], $bendahara->id);
        $this->assertSame(1, WaMessage::where('jenis', 'penutupan_simpanan')->count());

        // Dedup berdasarkan jenis + referensi.
        $this->assertNull($layanan->buatPesan('simpanan_masuk', $anggota, [], $pesan->referensi));
        $this->assertNotNull($layanan->buatPesan('simpanan_masuk', $anggota, [], 'REF-BARU'));

        // Kejadian nonaktif tidak membuat pesan.
        Pengaturan::set('wa_aktif_simpanan_masuk', '0');
        $this->assertNull($layanan->buatPesan('simpanan_masuk', $anggota, [], 'REF-NONAKTIF'));
        $this->assertSame(0, WaMessage::where('referensi', 'REF-NONAKTIF')->count());
    }

    public function test_halaman_notifikasi_filter_pengingat_massal_dan_tandai_terkirim(): void
    {
        Carbon::setTestNow('2026-05-10 08:00:00');
        $this->seed(AccountingSeeder::class);
        $bendahara = $this->pengguna('bendahara');
        $kasir = $this->pengguna('kasir');
        $ketua = $this->pengguna('ketua');
        $pengawas = $this->pengguna('pengawas');
        $anggota = $this->anggota(['nama' => 'Penunggak Uji', 'no_hp' => '0812-7777-8888']);

        $pinjaman = app(LoanService::class)->ajukan([
            'member_id' => $anggota->id, 'pokok' => 1200000, 'tenor_bulan' => 12,
            'jenis_bunga' => 'flat', 'bunga_persen' => 12,
            'tanggal_pengajuan' => '2026-04-01', 'tujuan' => 'Modal usaha',
        ], $kasir->id);
        app(LoanService::class)->periksa($pinjaman, $bendahara->id);
        $pinjaman = app(LoanService::class)->setujui($pinjaman, '2026-05-01', $ketua->id);

        // Atur ulang jadwal: satu H-1, satu lewat 5 hari, satu jauh di depan.
        $pinjaman->installments()->delete();
        $buat = fn (int $ke, string $tanggal) => LoanInstallment::create([
            'loan_id' => $pinjaman->id, 'ke' => $ke, 'tanggal_jatuh_tempo' => $tanggal,
            'pokok' => 100000, 'bunga' => 1000, 'total' => 101000, 'status' => 'belum',
        ]);
        $h1 = $buat(1, '2026-05-11');
        $lewat = $buat(2, '2026-05-05');
        $jauh = $buat(3, '2026-05-25');

        // Semua peran dengan wa.view bisa membuka halaman; hanya wa.manage yang bisa aksi.
        foreach ([$bendahara, $kasir, $ketua, $pengawas] as $bolehLihat) {
            $this->actingAs($bolehLihat)->get('/notifikasi')->assertOk()->assertSee('Notifikasi WhatsApp');
        }
        foreach ([$pengawas] as $tidakBoleh) {
            $this->actingAs($tidakBoleh)->post('/notifikasi/pengingat')->assertForbidden();
            $this->actingAs($tidakBoleh)->post('/notifikasi/1/terkirim')->assertForbidden();
        }

        // Buat pengingat massal: hanya H-1 dan lewat jatuh tempo (<= H+3) yang dibuat.
        $this->actingAs($bendahara)->post(route('notifications.reminder'))->assertRedirect(route('notifications.index'))->assertSessionHas('status');
        $this->assertSame(2, WaMessage::where('jenis', 'angsuran_jatuh_tempo')->count());
        $this->assertDatabaseHas('wa_messages', ['loan_installment_id' => $h1->id, 'jenis' => 'angsuran_jatuh_tempo']);
        $this->assertDatabaseHas('wa_messages', ['loan_installment_id' => $lewat->id, 'jenis' => 'angsuran_jatuh_tempo']);
        $this->assertDatabaseMissing('wa_messages', ['loan_installment_id' => $jauh->id]);

        $pengingat = WaMessage::where('loan_installment_id', $h1->id)->firstOrFail();
        $this->assertSame('6281277778888', $pengingat->nomor_tujuan);
        $this->assertStringContainsString('Penunggak Uji', $pengingat->pesan);
        $this->assertStringContainsString('11 Mei 2026', $pengingat->pesan);

        // Proses ulang tidak membuat duplikat.
        $this->actingAs($kasir)->post(route('notifications.reminder'))->assertRedirect(route('notifications.index'));
        $this->assertSame(2, WaMessage::where('jenis', 'angsuran_jatuh_tempo')->count());

        // Halaman menampilkan tautan wa.me dan tombol aksi.
        $halaman = $this->actingAs($pengawas)->get('/notifikasi');
        $halaman->assertOk()
            ->assertSee('wa.me/6281277778888?text=', false)
            ->assertSee('Buka WhatsApp')
            ->assertDontSee('Tandai Terkirim');

        $halamanBendahara = $this->actingAs($bendahara)->get('/notifikasi?jenis=angsuran_jatuh_tempo&tanggal_mulai=2026-05-10&tanggal_selesai=2026-05-10');
        $halamanBendahara->assertOk()
            ->assertSee('Penunggak Uji')
            ->assertSee('Tandai Terkirim')
            ->assertSee('Buka WhatsApp');

        // Filter jenis/tanggal menyaring daftar.
        $this->actingAs($bendahara)->get('/notifikasi?jenis=penutupan_simpanan')->assertOk()->assertDontSee('Penunggak Uji');
        $this->actingAs($bendahara)->get('/notifikasi?tanggal_mulai=2026-05-11')->assertOk()->assertDontSee('Penunggak Uji');

        // Tandai terkirim.
        $this->actingAs($bendahara)->post(route('notifications.sent', $pengingat))->assertRedirect(route('notifications.index'))->assertSessionHas('status');
        $pengingat->refresh();
        $this->assertSame('terkirim', $pengingat->status);
        $this->assertNotNull($pengingat->dikirim_at);
        $this->assertSame($bendahara->id, $pengingat->ditandai_oleh);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tandai_wa_terkirim', 'user_id' => $bendahara->id]);

        // Menandai ulang pesan terkirim ditolak.
        $this->actingAs($bendahara)->from('/notifikasi')->post(route('notifications.sent', $pengingat))->assertSessionHasErrors('umum');

        // Pengingat nonaktif tidak membuat pesan.
        Pengaturan::set('wa_aktif_angsuran_jatuh_tempo', '0');
        $this->actingAs($bendahara)->from('/notifikasi')->post(route('notifications.reminder'))->assertSessionHasErrors('umum');
    }

    public function test_tautan_whatsapp_tampil_di_detail_anggota_simpanan_dan_pinjaman(): void
    {
        $this->seed(AccountingSeeder::class);
        $bendahara = $this->pengguna('bendahara');
        $kasir = $this->pengguna('kasir');
        $ketua = $this->pengguna('ketua');
        $anggota = $this->anggota(['nama' => 'Tautan WA', 'no_hp' => '0812-9999-0000']);

        app(SavingsService::class)->catat([
            'member_id' => $anggota->id, 'jenis' => 'sukarela', 'jumlah' => 100000, 'tanggal' => '2026-05-01',
        ], $kasir->id);

        $pinjaman = app(LoanService::class)->ajukan([
            'member_id' => $anggota->id, 'pokok' => 1200000, 'tenor_bulan' => 12,
            'jenis_bunga' => 'flat', 'bunga_persen' => 12,
            'tanggal_pengajuan' => '2026-04-01', 'tujuan' => 'Modal usaha',
        ], $kasir->id);
        app(LoanService::class)->periksa($pinjaman, $bendahara->id);
        $pinjaman = app(LoanService::class)->setujui($pinjaman, '2026-05-01', $ketua->id);

        $this->actingAs($bendahara)->get(route('members.show', $anggota))
            ->assertOk()
            ->assertSee('wa.me/6281299990000?text=', false)
            ->assertSee('WhatsApp');

        $this->actingAs($bendahara)->get(route('savings.member', $anggota))
            ->assertOk()
            ->assertSee('wa.me/6281299990000?text=', false);

        $this->actingAs($bendahara)->get(route('loans.show', $pinjaman))
            ->assertOk()
            ->assertSee('wa.me/6281299990000?text=', false);
    }
}
