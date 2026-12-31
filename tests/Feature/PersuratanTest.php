<?php

namespace Tests\Feature;

use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\LetterTemplate;
use App\Models\LetterType;
use App\Models\OutgoingLetter;
use App\Support\Pengaturan;
use Database\Seeders\PersuratanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PersuratanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        LetterType::pastikanDefault();
        LetterTemplate::pastikanDefault();
    }

    /**
     * @return array<string, mixed>
     */
    protected function dataKeluar(array $ubah = []): array
    {
        return array_merge([
            'jenis' => 'undangan',
            'tanggal_surat' => '2026-12-10',
            'perihal' => 'Undangan Rapat Anggota',
            'tujuan_tipe' => 'anggota',
            'tujuan' => 'Seluruh Anggota Koperasi',
            'isi' => '<p>Dengan hormat, isi <strong>surat undangan</strong> rapat anggota.</p>',
            'tembusan' => "1. Pengurus Koperasi\n2. Arsip",
            'penandatangan_id' => '',
            'penandatangan_nama' => 'H. Slamet Riyadi',
            'penandatangan_jabatan' => 'Ketua Koperasi',
            'penandatangan_nip' => '19700101',
            'status' => '',
            'tanggal_kirim' => '',
        ], $ubah);
    }

    /**
     * @return array<string, mixed>
     */
    protected function dataMasuk(array $ubah = []): array
    {
        return array_merge([
            'tanggal_terima' => '2026-12-12',
            'jenis_kode' => 'undangan',
            'pengirim' => 'Kantor Desa Sukamaju',
            'nomor_surat' => '005/DS-SM/XII/2026',
            'tanggal_surat' => '2026-12-10',
            'perihal' => 'Undangan Musyawarah Desa',
            'ringkasan' => 'Musyawarah desa membahas program ekonomi masyarakat.',
            'penerima_id' => '',
            'instruksi' => '',
            'status_awal_disposisi' => 'baru',
        ], $ubah);
    }

    /**
     * @return array<string, mixed>
     */
    protected function dataPengaturanPersuratan(array $ubah = []): array
    {
        $jenis = [];
        foreach (LetterType::orderBy('id')->get() as $j) {
            $jenis[$j->id] = [
                'nama' => $j->nama,
                'kode_klasifikasi' => $j->kode_klasifikasi,
                'aktif' => $j->aktif ? '1' : '0',
            ];
        }

        $template = [];
        foreach (LetterTemplate::orderBy('id')->get() as $t) {
            $template[$t->id] = [
                'nama' => $t->nama,
                'perihal' => $t->perihal,
                'jenis_kode' => $t->jenis_kode,
                'isi' => $t->isi,
                'aktif' => $t->aktif ? '1' : '0',
            ];
        }

        return array_merge([
            'format_nomor_surat' => '{nomor}/{kode}/{romawi}/{tahun}',
            'format_agenda_masuk' => 'AG-{nomor}/{romawi}/{tahun}',
            'surat_penandatangan_id' => '',
            'surat_penandatangan_jabatan' => 'Ketua Koperasi',
            'surat_penandatangan_nip' => '',
            'surat_kaki' => 'Dokumen ini diterbitkan secara elektronik oleh koperasi dan sah tanpa tanda tangan basah.',
            'jenis' => $jenis,
            'template' => $template,
        ], $ubah);
    }

    public function test_nomor_otomatis_per_jenis_tahun_dan_format_pengaturan(): void
    {
        $ketua = $this->pengguna('ketua');

        $this->actingAs($ketua)->post('/persuratan/surat-keluar', $this->dataKeluar())->assertRedirect();
        $s1 = OutgoingLetter::firstOrFail();
        $this->assertSame('001/005/XII/2026', $s1->nomor);
        $this->assertSame(1, (int) $s1->nomor_urut);
        $this->assertSame(2026, (int) $s1->tahun);
        $this->assertSame('draf', $s1->status);

        $this->actingAs($ketua)->post('/persuratan/surat-keluar', $this->dataKeluar(['tanggal_surat' => '2026-12-15']))->assertRedirect();
        $this->assertSame('002/005/XII/2026', OutgoingLetter::orderByDesc('id')->firstOrFail()->nomor);

        // Jenis berbeda memakai urutan sendiri (mulai 001) dan kode klasifikasinya.
        $this->actingAs($ketua)->post('/persuratan/surat-keluar', $this->dataKeluar([
            'jenis' => 'pemberitahuan', 'tanggal_surat' => '2026-12-20', 'perihal' => 'Pemberitahuan Jadwal',
        ]))->assertRedirect();
        $this->assertSame('001/006/XII/2026', OutgoingLetter::orderByDesc('id')->firstOrFail()->nomor);

        // Tahun berbeda memakai urutan baru mulai 001.
        $this->actingAs($ketua)->post('/persuratan/surat-keluar', $this->dataKeluar([
            'tanggal_surat' => '2027-01-05', 'perihal' => 'Undangan Tahun Baru',
        ]))->assertRedirect();
        $this->assertSame('001/005/I/2027', OutgoingLetter::orderByDesc('id')->firstOrFail()->nomor);

        // Ubah format lewat Pengaturan Persuratan.
        $admin = $this->pengguna('super_admin');
        $this->actingAs($admin)->put('/pengaturan/persuratan', $this->dataPengaturanPersuratan([
            'format_nomor_surat' => '{nomor}/{kode_jenis}/{romawi}/{tahun}',
            'format_agenda_masuk' => 'SM-{nomor}/{tahun}',
            'surat_kaki' => 'Kaki surat uji.',
        ]))->assertRedirect(route('settings.persuratan.index'))->assertSessionHas('status');

        $this->assertSame('{nomor}/{kode_jenis}/{romawi}/{tahun}', Pengaturan::get('format_nomor_surat'));
        $this->assertSame('SM-{nomor}/{tahun}', Pengaturan::get('format_agenda_masuk'));

        $this->actingAs($ketua)->post('/persuratan/surat-keluar', $this->dataKeluar([
            'tanggal_surat' => '2026-12-21', 'perihal' => 'Undangan Format Baru',
        ]))->assertRedirect();
        $this->assertSame('003/undangan/XII/2026', OutgoingLetter::orderByDesc('id')->firstOrFail()->nomor);

        $this->actingAs($ketua)->post('/persuratan/surat-masuk', $this->dataMasuk(['tanggal_terima' => '2026-12-21']))->assertRedirect();
        $this->assertSame('SM-001/2026', IncomingLetter::firstOrFail()->nomor_agenda);
    }

    public function test_crud_surat_keluar_lampiran_dan_alur_status(): void
    {
        $bendahara = $this->pengguna('bendahara');
        $ketua = $this->pengguna('ketua');

        $this->actingAs($bendahara)->get('/persuratan/surat-keluar/baru')->assertOk()
            ->assertSee('Buat Surat Keluar')
            ->assertSee('Penandatangan')
            ->assertSee('Draf');

        $this->actingAs($bendahara)->post('/persuratan/surat-keluar', $this->dataKeluar([
            'perihal' => 'Undangan Rapat Pengurus',
            'status' => 'terkirim', // pengurus/bendahara tidak boleh langsung mengirim
            'lampiran' => UploadedFile::fake()->create('lampiran.pdf', 120, 'application/pdf'),
        ]))->assertRedirect();

        $surat = OutgoingLetter::firstOrFail();
        $this->assertSame('draf', $surat->status);
        $this->assertNotEmpty($surat->lampiran_path);
        $this->assertSame('lampiran.pdf', $surat->lampiran_nama);
        $this->assertFileExists(public_path($surat->lampiran_path));

        $this->actingAs($bendahara)->get('/persuratan/surat-keluar/'.$surat->id)->assertOk()
            ->assertSee('Undangan Rapat Pengurus')
            ->assertSee('Draf')
            ->assertSee('H. Slamet Riyadi');

        $this->actingAs($bendahara)->get('/persuratan/surat-keluar/'.$surat->id.'/lampiran')->assertOk();

        // Ubah surat dan hapus lampiran.
        $pathLama = $surat->lampiran_path;
        $this->actingAs($bendahara)->put('/persuratan/surat-keluar/'.$surat->id, $this->dataKeluar([
            'perihal' => 'Undangan Rapat Pengurus Diperbarui',
            'tujuan' => 'Pengurus Koperasi',
            'tujuan_tipe' => 'pengurus',
            'hapus_lampiran' => '1',
        ]))->assertRedirect(route('letters.outgoing.show', $surat));

        $surat->refresh();
        $this->assertSame('Undangan Rapat Pengurus Diperbarui', $surat->perihal);
        $this->assertSame('Pengurus Koperasi', $surat->tujuan);
        $this->assertNull($surat->lampiran_path);
        $this->assertFileDoesNotExist(public_path($pathLama));
        $this->assertSame('draf', $surat->status);

        // Bendahara tidak boleh menandatangani.
        $this->actingAs($bendahara)->post('/persuratan/surat-keluar/'.$surat->id.'/tandatangani')->assertForbidden();
        $this->assertSame('draf', $surat->fresh()->status);

        // Ketua menandatangani, mengirim, lalu mengarsipkan.
        $this->actingAs($ketua)->post('/persuratan/surat-keluar/'.$surat->id.'/tandatangani')
            ->assertRedirect(route('letters.outgoing.show', $surat));
        $this->assertSame('ditandatangani', $surat->fresh()->status);
        $this->assertNotNull($surat->fresh()->ditandatangani_at);
        $this->assertSame($ketua->id, (int) $surat->fresh()->ditandatangani_oleh);

        $this->actingAs($ketua)->post('/persuratan/surat-keluar/'.$surat->id.'/tandatangani')
            ->assertSessionHasErrors('umum');

        $this->actingAs($ketua)->post('/persuratan/surat-keluar/'.$surat->id.'/kirim', [
            'tanggal_kirim' => '2026-12-20',
        ])->assertRedirect(route('letters.outgoing.show', $surat));
        $this->assertSame('terkirim', $surat->fresh()->status);
        $this->assertSame('2026-12-20', $surat->fresh()->tanggal_kirim->toDateString());

        $this->actingAs($ketua)->post('/persuratan/surat-keluar/'.$surat->id.'/kirim')->assertSessionHasErrors('umum');

        $this->actingAs($ketua)->post('/persuratan/surat-keluar/'.$surat->id.'/arsipkan')
            ->assertRedirect(route('letters.outgoing.show', $surat));
        $this->assertSame('diarsipkan', $surat->fresh()->status);

        // Hapus surat.
        $this->actingAs($ketua)->delete('/persuratan/surat-keluar/'.$surat->id)
            ->assertRedirect(route('letters.outgoing.index'));
        $this->assertDatabaseMissing('outgoing_letters', ['id' => $surat->id]);
    }

    public function test_cetak_surat_keluar_berkop_dan_template_terisi(): void
    {
        $ketua = $this->pengguna('ketua');

        $this->actingAs($ketua)->get('/persuratan/surat-keluar/baru?template=undangan_rapat')->assertOk()
            ->assertSee('Undangan Rapat Pengurus dan Anggota')
            ->assertSee('Hari/Tanggal')
            ->assertSee('Koperasi Desa Sukamaju Sejahtera');

        $this->actingAs($ketua)->post('/persuratan/surat-keluar', $this->dataKeluar([
            'jenis' => 'undangan',
            'perihal' => 'Undangan Rapat Anggota Tahunan',
            'tujuan_tipe' => 'anggota',
            'tujuan' => 'Seluruh Anggota Koperasi',
            'isi' => '<p>Dengan hormat, kami mengundang <strong>Bapak/Ibu</strong> pada rapat tahunan.</p><ul><li>Hari: Sabtu</li><li>Tempat: Balai Desa</li></ul>',
            'tembusan' => "1. Pengurus Koperasi\n2. Arsip",
            'penandatangan_nip' => '19700101',
            'status' => 'ditandatangani',
        ]))->assertRedirect();
        $surat = OutgoingLetter::firstOrFail();

        $respon = $this->actingAs($ketua)->get('/persuratan/surat-keluar/'.$surat->id.'/cetak');
        $respon->assertOk()
            ->assertSee('SURAT UNDANGAN')
            ->assertSee('Nomor: '.$surat->nomor)
            ->assertSee('Undangan Rapat Anggota Tahunan')
            ->assertSee('Seluruh Anggota Koperasi')
            ->assertSee('Bapak/Ibu')
            ->assertSee('Balai Desa')
            ->assertSee('H. Slamet Riyadi')
            ->assertSee('Ketua Koperasi')
            ->assertSee('NIP. 19700101')
            ->assertSee('Tembusan:')
            ->assertSee('Pengurus Koperasi')
            ->assertSee('ttd-tunggal', false)
            ->assertSee('kaki-surat', false)
            ->assertSee('print-toolbar', false)
            ->assertSee('counter(page)', false)
            ->assertSee('Dokumen ini diterbitkan secara elektronik');
        $html = $respon->getContent();
        $this->assertStringContainsString('KOPERASI DESA SUKAMAJU SEJAHTERA', strtoupper($html));

        // Template dapat diubah lewat Pengaturan Persuratan.
        $admin = $this->pengguna('super_admin');
        $template = LetterTemplate::where('kode', 'undangan_rapat')->firstOrFail();
        $data = $this->dataPengaturanPersuratan();
        $data['template'][$template->id]['isi'] = '<p>Isi template baru untuk {nama_koperasi}.</p>';
        $data['template'][$template->id]['perihal'] = 'Undangan Rapat Perubahan';
        $this->actingAs($admin)->put('/pengaturan/persuratan', $data)->assertRedirect(route('settings.persuratan.index'));

        $this->assertSame('<p>Isi template baru untuk {nama_koperasi}.</p>', $template->fresh()->isi);
        $this->actingAs($ketua)->get('/persuratan/surat-keluar/baru?template=undangan_rapat')->assertOk()
            ->assertSee('Isi template baru untuk Koperasi Desa Sukamaju Sejahtera.');
    }

    public function test_crud_surat_masuk_dan_disposisi_berubah_status(): void
    {
        $ketua = $this->pengguna('ketua');
        $bendahara = $this->pengguna('bendahara');
        $pengurus = $this->pengguna('pengurus');

        $this->actingAs($pengurus)->get('/persuratan/surat-masuk/baru')->assertOk()
            ->assertSee('Catat Surat Masuk')
            ->assertSee('Disposisi Awal');

        $this->actingAs($pengurus)->post('/persuratan/surat-masuk', $this->dataMasuk([
            'penerima_id' => $bendahara->id,
            'instruksi' => 'Siapkan laporan untuk rapat',
            'status_awal_disposisi' => 'baru',
        ]))->assertRedirect();

        $surat = IncomingLetter::firstOrFail();
        $this->assertSame('AG-001/XII/2026', $surat->nomor_agenda);
        $this->assertSame(2026, (int) $surat->tahun);
        $this->assertSame('baru', $surat->status_disposisi);
        $this->assertDatabaseHas('letter_dispositions', [
            'incoming_letter_id' => $surat->id,
            'penerima_id' => $bendahara->id,
            'instruksi' => 'Siapkan laporan untuk rapat',
            'status' => 'baru',
        ]);

        $this->actingAs($pengurus)->get('/persuratan/surat-masuk/'.$surat->id)->assertOk()
            ->assertSee('Undangan Musyawarah Desa')
            ->assertSee('Siapkan laporan untuk rapat')
            ->assertSee('Riwayat Disposisi');

        // Ubah data surat masuk.
        $this->actingAs($pengurus)->put('/persuratan/surat-masuk/'.$surat->id, $this->dataMasuk([
            'perihal' => 'Undangan Musyawarah Desa (Revisi)',
            'ringkasan' => 'Ringkasan diperbarui.',
        ]))->assertRedirect(route('letters.incoming.show', $surat));
        $this->assertSame('Undangan Musyawarah Desa (Revisi)', $surat->fresh()->perihal);
        $this->assertSame('AG-001/XII/2026', $surat->fresh()->nomor_agenda);

        // Tambah disposisi kedua.
        $this->actingAs($pengurus)->post('/persuratan/surat-masuk/'.$surat->id.'/disposisi', [
            'penerima_id' => $ketua->id,
            'instruksi' => 'Mohon arahan ketua',
            'status' => 'diproses',
        ])->assertRedirect(route('letters.incoming.show', $surat));

        $disposisi = LetterDisposition::where('penerima_id', $ketua->id)->firstOrFail();
        $this->assertSame('diproses', $disposisi->status);
        $this->assertSame('diproses', $surat->fresh()->status_disposisi);

        // Filter status mengikuti disposisi terakhir.
        $this->actingAs($pengurus)->get('/persuratan/surat-masuk?status=diproses')->assertOk()
            ->assertSee('AG-001/XII/2026');
        $this->actingAs($pengurus)->get('/persuratan/surat-masuk?status=baru')->assertOk()
            ->assertDontSee('AG-001/XII/2026');

        // Ubah status disposisi menjadi selesai.
        $this->actingAs($pengurus)->put('/persuratan/surat-masuk/'.$surat->id.'/disposisi/'.$disposisi->id, [
            'instruksi' => 'Sudah ditindaklanjuti',
            'status' => 'selesai',
            'catatan' => 'Selesai sesuai arahan',
        ])->assertRedirect(route('letters.incoming.show', $surat));

        $this->assertSame('selesai', $disposisi->fresh()->status);
        $this->assertSame('selesai', $surat->fresh()->status_disposisi);
        $this->actingAs($pengurus)->get('/persuratan/surat-masuk?status=selesai')->assertOk()
            ->assertSee('AG-001/XII/2026');

        // Hapus surat masuk.
        $this->actingAs($pengurus)->delete('/persuratan/surat-masuk/'.$surat->id)
            ->assertRedirect(route('letters.incoming.index'));
        $this->assertDatabaseMissing('incoming_letters', ['id' => $surat->id]);
        $this->assertDatabaseMissing('letter_dispositions', ['incoming_letter_id' => $surat->id]);
    }

    public function test_validasi_wajib_surat_dan_pengaturan(): void
    {
        $ketua = $this->pengguna('ketua');

        $this->actingAs($ketua)->from('/persuratan/surat-keluar/baru')->post('/persuratan/surat-keluar', [])
            ->assertSessionHasErrors(['jenis', 'tanggal_surat', 'perihal', 'tujuan_tipe', 'tujuan', 'isi']);
        $this->assertSame(0, OutgoingLetter::count());

        $this->actingAs($ketua)->from('/persuratan/surat-keluar/baru')->post('/persuratan/surat-keluar', $this->dataKeluar([
            'lampiran' => UploadedFile::fake()->create('virus.txt', 10, 'text/plain'),
        ]))->assertSessionHasErrors('lampiran');

        $this->actingAs($ketua)->post('/persuratan/surat-keluar', $this->dataKeluar([
            'isi' => '   ',
        ]))->assertSessionHasErrors('isi');

        $this->actingAs($ketua)->from('/persuratan/surat-masuk/baru')->post('/persuratan/surat-masuk', [])
            ->assertSessionHasErrors(['tanggal_terima', 'pengirim', 'nomor_surat', 'tanggal_surat', 'perihal']);
        $this->assertSame(0, IncomingLetter::count());

        $penerima = $this->pengguna('bendahara');
        $this->actingAs($ketua)->post('/persuratan/surat-masuk', $this->dataMasuk([
            'penerima_id' => $penerima->id,
        ]))->assertSessionHasErrors('instruksi');
        $this->actingAs($ketua)->post('/persuratan/surat-masuk', $this->dataMasuk([
            'instruksi' => 'Tindak lanjuti',
        ]))->assertSessionHasErrors('penerima_id');

        $this->actingAs($ketua)->from('/persuratan/jenis')->post('/persuratan/jenis', [])
            ->assertSessionHasErrors('nama');

        $admin = $this->pengguna('super_admin');
        $this->actingAs($admin)->from('/pengaturan/persuratan')->put('/pengaturan/persuratan', $this->dataPengaturanPersuratan([
            'format_nomor_surat' => 'tanpa-placeholder',
            'format_agenda_masuk' => 'tanpa-placeholder',
        ]))->assertSessionHasErrors(['format_nomor_surat', 'format_agenda_masuk']);
    }

    public function test_arsip_filter_retensi_dan_ekspor_csv(): void
    {
        $ketua = $this->pengguna('ketua');

        $this->actingAs($ketua)->post('/persuratan/surat-keluar', $this->dataKeluar([
            'perihal' => 'Surat Terkirim Penting', 'status' => 'terkirim', 'tanggal_kirim' => '2026-12-11',
        ]))->assertRedirect();
        $terkirim = OutgoingLetter::firstOrFail();
        $this->actingAs($ketua)->post('/persuratan/surat-keluar', $this->dataKeluar([
            'jenis' => 'pemberitahuan', 'perihal' => 'Surat Draf Biasa', 'status' => 'draf',
        ]))->assertRedirect();
        $draf = OutgoingLetter::where('perihal', 'Surat Draf Biasa')->firstOrFail();
        $this->actingAs($ketua)->post('/persuratan/surat-masuk', $this->dataMasuk([
            'perihal' => 'Surat Masuk Penting', 'penerima_id' => $ketua->id, 'instruksi' => 'Tindak lanjuti', 'status_awal_disposisi' => 'selesai',
        ]))->assertRedirect();
        $masuk = IncomingLetter::firstOrFail();

        $this->actingAs($ketua)->get('/persuratan/arsip')->assertOk()
            ->assertSee('Arsip Surat')
            ->assertSee($terkirim->nomor)
            ->assertSee($draf->nomor)
            ->assertSee($masuk->nomor_agenda);

        $this->actingAs($ketua)->get('/persuratan/arsip?tahun=2026&jenis=keluar&status=terkirim&q=Penting')->assertOk()
            ->assertSee($terkirim->nomor)
            ->assertDontSee($draf->nomor)
            ->assertDontSee($masuk->nomor_agenda);

        $this->actingAs($ketua)->get('/persuratan/arsip?jenis=masuk')->assertOk()
            ->assertSee($masuk->nomor_agenda)
            ->assertDontSee($terkirim->nomor);

        // Ekspor CSV mengikuti filter yang sama.
        $csv = $this->actingAs($ketua)->get('/persuratan/arsip/ekspor?jenis=keluar&status=terkirim');
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('content-type'));
        $isiCsv = $csv->streamedContent();
        $this->assertStringContainsString('Jenis Arsip', $isiCsv);
        $this->assertStringContainsString('Surat Keluar', $isiCsv);
        $this->assertStringContainsString($terkirim->nomor, $isiCsv);
        $this->assertStringNotContainsString($draf->nomor, $isiCsv);

        // Tandai arsip permanen lalu retensi.
        $this->actingAs($ketua)->post('/persuratan/arsip/retensi', [
            'jenis' => 'keluar', 'id' => $terkirim->id, 'arsip_permanen' => '1',
        ])->assertRedirect();
        $this->assertTrue((bool) $terkirim->fresh()->arsip_permanen);
        $this->assertNull($terkirim->fresh()->retensi_sampai);

        $this->actingAs($ketua)->post('/persuratan/arsip/retensi', [
            'jenis' => 'masuk', 'id' => $masuk->id, 'retensi_sampai' => '2031-12-31',
        ])->assertRedirect();
        $this->assertFalse((bool) $masuk->fresh()->arsip_permanen);
        $this->assertSame('2031-12-31', $masuk->fresh()->retensi_sampai->toDateString());
    }

    public function test_buku_agenda_rekap_dan_cetak(): void
    {
        $ketua = $this->pengguna('ketua', ['name' => 'H. Slamet Riyadi']);

        $this->actingAs($ketua)->post('/persuratan/surat-keluar', $this->dataKeluar([
            'tanggal_surat' => '2026-01-15', 'perihal' => 'Surat Januari',
        ]))->assertRedirect();
        $this->actingAs($ketua)->post('/persuratan/surat-keluar', $this->dataKeluar([
            'tanggal_surat' => '2026-02-10', 'perihal' => 'Surat Februari',
        ]))->assertRedirect();
        $this->actingAs($ketua)->post('/persuratan/surat-masuk', $this->dataMasuk([
            'tanggal_terima' => '2026-01-20', 'tanggal_surat' => '2026-01-18',
        ]))->assertRedirect();

        $this->actingAs($ketua)->get('/persuratan/buku-agenda?tahun=2026')->assertOk()
            ->assertSee('Buku Agenda Surat')
            ->assertViewHas('bulan', function (array $bulan) {
                return $bulan[1]['masuk'] === 1
                    && $bulan[1]['keluar'] === 1
                    && $bulan[2]['keluar'] === 1
                    && $bulan[2]['masuk'] === 0;
            })
            ->assertViewHas('totalMasuk', 1)
            ->assertViewHas('totalKeluar', 2)
            ->assertViewHas('total', 3);

        $this->actingAs($ketua)->get('/persuratan/buku-agenda/cetak?tahun=2026')->assertOk()
            ->assertSee('BUKU AGENDA SURAT')
            ->assertSee('Tahun 2026')
            ->assertSee('Januari')
            ->assertSee('Februari')
            ->assertSee('Total')
            ->assertSee('H. Slamet Riyadi')
            ->assertSee('ttd-grid', false)
            ->assertSee('print-toolbar', false)
            ->assertSee('@bottom-right', false);
    }

    public function test_hak_akses_persuratan_sesuai_peran(): void
    {
        $admin = $this->pengguna('super_admin');
        $ketua = $this->pengguna('ketua');
        $bendahara = $this->pengguna('bendahara');
        $pengurus = $this->pengguna('pengurus');
        $pengawas = $this->pengguna('pengawas');
        $kasir = $this->pengguna('kasir');

        $this->actingAs($ketua)->post('/persuratan/surat-keluar', $this->dataKeluar(['perihal' => 'Draf Satu']))->assertRedirect();
        $draf1 = OutgoingLetter::firstOrFail();
        $this->actingAs($ketua)->post('/persuratan/surat-keluar', $this->dataKeluar(['perihal' => 'Draf Dua']))->assertRedirect();
        $draf2 = OutgoingLetter::where('perihal', 'Draf Dua')->firstOrFail();
        $this->actingAs($ketua)->post('/persuratan/surat-masuk', $this->dataMasuk())->assertRedirect();
        $masuk = IncomingLetter::firstOrFail();

        // Super admin dan ketua: kelola semua, tanda tangan, pengaturan persuratan.
        foreach ([$admin, $ketua] as $pemimpin) {
            $this->actingAs($pemimpin)->get('/persuratan')->assertOk();
            $this->actingAs($pemimpin)->get('/persuratan/surat-keluar')->assertOk();
            $this->actingAs($pemimpin)->get('/persuratan/surat-keluar/baru')->assertOk();
            $this->actingAs($pemimpin)->get('/persuratan/surat-keluar/'.$draf1->id.'/cetak')->assertOk();
            $this->actingAs($pemimpin)->get('/persuratan/surat-masuk/baru')->assertOk();
            $this->actingAs($pemimpin)->get('/persuratan/jenis')->assertOk();
            $this->actingAs($pemimpin)->get('/persuratan/arsip')->assertOk();
            $this->actingAs($pemimpin)->get('/persuratan/buku-agenda')->assertOk();
            $this->actingAs($pemimpin)->get('/pengaturan/persuratan')->assertOk();
            $this->actingAs($pemimpin)->get('/dasbor')->assertOk()->assertSee('Persuratan');
        }

        $this->actingAs($ketua)->post('/persuratan/surat-keluar/'.$draf1->id.'/tandatangani')->assertRedirect();
        $this->assertSame('ditandatangani', $draf1->fresh()->status);
        $this->actingAs($admin)->post('/persuratan/surat-keluar/'.$draf2->id.'/tandatangani')->assertRedirect();
        $this->assertSame('ditandatangani', $draf2->fresh()->status);

        // Bendahara dan pengurus: buat draf, catat surat masuk & disposisi; tidak boleh tanda tangan atau atur persuratan.
        foreach ([$bendahara, $pengurus] as $petugas) {
            $this->actingAs($petugas)->get('/persuratan')->assertOk();
            $this->actingAs($petugas)->get('/persuratan/surat-keluar')->assertOk();
            $this->actingAs($petugas)->get('/persuratan/surat-keluar/baru')->assertOk();
            $this->actingAs($petugas)->post('/persuratan/surat-keluar', $this->dataKeluar([
                'perihal' => 'Draf dari '.$petugas->role,
                'status' => 'terkirim',
            ]))->assertRedirect();
            $baru = OutgoingLetter::where('perihal', 'Draf dari '.$petugas->role)->firstOrFail();
            $this->assertSame('draf', $baru->status);

            $this->actingAs($petugas)->post('/persuratan/surat-keluar/'.$baru->id.'/tandatangani')->assertForbidden();
            $this->actingAs($petugas)->post('/persuratan/surat-keluar/'.$baru->id.'/kirim')->assertSessionHasErrors('umum');
            $this->actingAs($petugas)->get('/pengaturan/persuratan')->assertForbidden();
            $this->actingAs($petugas)->put('/pengaturan/persuratan', $this->dataPengaturanPersuratan())->assertForbidden();

            $this->actingAs($petugas)->get('/persuratan/surat-masuk/baru')->assertOk();
            $this->actingAs($petugas)->post('/persuratan/surat-masuk', $this->dataMasuk([
                'perihal' => 'Masuk dari '.$petugas->role,
                'penerima_id' => $ketua->id,
                'instruksi' => 'Disposisi dari '.$petugas->role,
            ]))->assertRedirect();
            $masukBaru = IncomingLetter::where('perihal', 'Masuk dari '.$petugas->role)->firstOrFail();
            $this->assertSame('baru', $masukBaru->status_disposisi);
            $this->actingAs($petugas)->get('/persuratan/surat-masuk/'.$masukBaru->id)->assertOk();
            $this->actingAs($petugas)->post('/persuratan/surat-masuk/'.$masuk->id.'/disposisi', [
                'penerima_id' => $bendahara->id,
                'instruksi' => 'Tindak lanjuti disposisi',
                'status' => 'diproses',
            ])->assertRedirect();
        }

        // Pengawas: hanya lihat dan cetak.
        $this->actingAs($pengawas)->get('/persuratan')->assertOk();
        $this->actingAs($pengawas)->get('/persuratan/surat-keluar')->assertOk();
        $this->actingAs($pengawas)->get('/persuratan/surat-keluar/'.$draf1->id)->assertOk();
        $this->actingAs($pengawas)->get('/persuratan/surat-keluar/'.$draf1->id.'/cetak')->assertOk();
        $this->actingAs($pengawas)->get('/persuratan/surat-masuk')->assertOk();
        $this->actingAs($pengawas)->get('/persuratan/surat-masuk/'.$masuk->id)->assertOk();
        $this->actingAs($pengawas)->get('/persuratan/arsip')->assertOk();
        $this->actingAs($pengawas)->get('/persuratan/arsip/ekspor')->assertOk();
        $this->actingAs($pengawas)->get('/persuratan/buku-agenda')->assertOk();
        $this->actingAs($pengawas)->get('/persuratan/buku-agenda/cetak')->assertOk();
        $this->actingAs($pengawas)->get('/persuratan/surat-keluar/baru')->assertForbidden();
        $this->actingAs($pengawas)->post('/persuratan/surat-keluar', $this->dataKeluar())->assertForbidden();
        $this->actingAs($pengawas)->post('/persuratan/surat-keluar/'.$draf1->id.'/tandatangani')->assertForbidden();
        $this->actingAs($pengawas)->get('/persuratan/surat-masuk/baru')->assertForbidden();
        $this->actingAs($pengawas)->post('/persuratan/surat-masuk', $this->dataMasuk())->assertForbidden();
        $this->actingAs($pengawas)->post('/persuratan/surat-masuk/'.$masuk->id.'/disposisi', [
            'penerima_id' => $ketua->id, 'instruksi' => 'Coba',
        ])->assertForbidden();
        $this->actingAs($pengawas)->get('/persuratan/jenis')->assertForbidden();
        $this->actingAs($pengawas)->post('/persuratan/arsip/retensi', ['jenis' => 'keluar', 'id' => $draf1->id])->assertForbidden();
        $this->actingAs($pengawas)->get('/pengaturan/persuratan')->assertForbidden();

        // Kasir: tanpa akses persuratan dan menu tidak tampil.
        foreach (['/persuratan', '/persuratan/surat-keluar', '/persuratan/surat-masuk', '/persuratan/arsip', '/persuratan/buku-agenda', '/persuratan/jenis', '/pengaturan/persuratan'] as $url) {
            $this->actingAs($kasir)->get($url)->assertForbidden();
        }
        $this->actingAs($kasir)->get('/dasbor')->assertOk()->assertDontSee('Persuratan');

        // Tamu diarahkan ke halaman masuk.
        auth()->logout();
        $this->get('/persuratan')->assertRedirect(route('login'));
        $this->get('/persuratan/surat-keluar/'.$draf1->id.'/cetak')->assertRedirect(route('login'));
    }

    public function test_seeder_persuratan_demo(): void
    {
        $admin = $this->pengguna('super_admin', ['username' => 'admin', 'name' => 'Administrator Sistem']);
        $ketua = $this->pengguna('ketua', ['username' => 'ketua', 'name' => 'H. Slamet Riyadi']);
        $this->pengguna('bendahara', ['username' => 'bendahara']);
        $this->pengguna('pengurus', ['username' => 'pengurus']);
        $this->pengguna('pengawas', ['username' => 'pengawas']);
        $this->pengguna('kasir', ['username' => 'kasir']);

        $this->seed(PersuratanSeeder::class);

        $this->assertSame(4, LetterTemplate::count());
        $this->assertSame(10, OutgoingLetter::count());
        $this->assertSame(6, IncomingLetter::count());
        $this->assertGreaterThanOrEqual(6, LetterDisposition::count());

        foreach (array_keys(OutgoingLetter::daftarStatus()) as $status) {
            $this->assertGreaterThan(0, OutgoingLetter::where('status', $status)->count(), 'Status '.$status.' tidak ada di seeder.');
        }
        foreach (array_keys(IncomingLetter::daftarStatus()) as $status) {
            $this->assertGreaterThan(0, IncomingLetter::where('status_disposisi', $status)->count(), 'Status disposisi '.$status.' tidak ada di seeder.');
        }

        $tahun = (int) Pengaturan::get('tahun_buku', now()->year);
        $this->assertSame(10, OutgoingLetter::where('tahun', $tahun)->count());
        $this->assertSame(6, IncomingLetter::where('tahun', $tahun)->count());
        $this->assertTrue(OutgoingLetter::where('arsip_permanen', true)->exists());
        $this->assertTrue(IncomingLetter::whereNotNull('retensi_sampai')->orWhere('arsip_permanen', true)->exists());
        $this->assertTrue(OutgoingLetter::where('created_by', $admin->id)->exists());
        $this->assertTrue(OutgoingLetter::where('ditandatangani_oleh', $ketua->id)->exists());
    }
}
