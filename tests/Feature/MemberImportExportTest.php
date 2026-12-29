<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Services\MemberImportService;
use App\Support\SpreadsheetReader;
use App\Support\SpreadsheetWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MemberImportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_ekspor_csv_berisi_data_anggota(): void
    {
        $admin = $this->pengguna('super_admin');
        $this->anggota(['nama' => 'Ekspor Satu', 'tanggal_masuk' => '2026-02-01']);
        $this->anggota(['nama' => 'Ekspor Dua', 'tanggal_masuk' => '2026-02-02']);

        $respon = $this->actingAs($admin)->get('/anggota/ekspor?format=csv');

        $respon->assertOk();
        $this->assertStringContainsString('text/csv', $respon->headers->get('Content-Type'));
        $this->assertStringContainsString('data-anggota', $respon->headers->get('Content-Disposition'));

        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $respon->getContent()) ?? '';
        $baris = array_map(fn ($l) => str_getcsv($l, ',', '"', ''), preg_split('/\r\n|\n|\r/', trim($isi)));

        $this->assertSame(array_merge(['Nomor Anggota'], MemberImportService::KOLOM_TEMPLATE), $baris[0]);
        $this->assertCount(3, $baris);
        $this->assertSame('ANG-2026-0001', $baris[1][0]);
        $this->assertSame('Ekspor Satu', $baris[1][2]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ekspor_anggota']);
    }

    public function test_ekspor_xlsx_dapat_dibaca_kembali(): void
    {
        $admin = $this->pengguna('super_admin');
        $this->anggota(['nama' => 'Anggota Xlsx', 'tanggal_masuk' => '2026-03-01']);

        $respon = $this->actingAs($admin)->get('/anggota/ekspor?format=xlsx');
        $respon->assertOk();
        $this->assertStringContainsString('spreadsheetml', $respon->headers->get('Content-Type'));

        $tmp = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($tmp, $respon->getContent());
        $baris = SpreadsheetReader::baca($tmp, 'data.xlsx');
        unlink($tmp);

        $this->assertCount(2, $baris);
        $this->assertSame('Nomor Anggota', $baris[0][0]);
        $this->assertSame('NIK', $baris[0][1]);
        $this->assertSame('ANG-2026-0001', $baris[1][0]);
        $this->assertSame('Anggota Xlsx', $baris[1][2]);
    }

    public function test_ekspor_mengikuti_filter_status(): void
    {
        $admin = $this->pengguna('super_admin');
        $this->anggota(['nama' => 'Aktif Sekali', 'status' => 'aktif']);
        $this->anggota(['nama' => 'Keluar Sekali', 'status' => 'keluar']);

        $respon = $this->actingAs($admin)->get('/anggota/ekspor?format=csv&status=keluar');
        $isi = $respon->getContent();

        $this->assertStringContainsString('Keluar Sekali', $isi);
        $this->assertStringNotContainsString('Aktif Sekali', $isi);
    }

    public function test_impor_csv_menambah_anggota_dan_melewati_baris_tidak_valid(): void
    {
        $admin = $this->pengguna('super_admin');

        $csv = implode("\n", [
            'NIK,Nama,Tempat Lahir,Tanggal Lahir,Jenis Kelamin,Alamat,RT,RW,Desa,Kecamatan,Pekerjaan,No HP,Tanggal Masuk,Status',
            '3301010101800001,Ani Impor,Cilacap,1980-01-01,P,Jl. Mawar 1,001,002,Sukamaju,Cilacap Tengah,Ibu Rumah Tangga,081111111111,15/03/2026,aktif',
            '3301010202850002,Andi Impor,Cilacap,,Laki-laki,,002,003,Sukamaju,,Petani,,2026-04-01,',
            '123,Budi Salah,Cilacap,1990-01-01,L,,001,001,Sukamaju,,Petani,,2026-04-01,aktif',
            '3301010101800001,Ani Ganda,Cilacap,1980-01-01,P,,001,002,Sukamaju,,Petani,,2026-04-01,aktif',
        ]);

        $berkas = UploadedFile::fake()->createWithContent('anggota.csv', $csv);

        $this->actingAs($admin)
            ->post('/anggota/impor', ['file' => $berkas])
            ->assertRedirect(route('members.import.form'))
            ->assertSessionHas('hasil_impor');

        $hasil = session('hasil_impor');
        $this->assertSame(2, $hasil['berhasil']);
        $this->assertSame(2, $hasil['dilewati']);
        $this->assertCount(2, $hasil['galat']);

        $ani = Member::where('nik', '3301010101800001')->firstOrFail();
        $this->assertSame('Ani Impor', $ani->nama);
        $this->assertSame('ANG-2026-0001', $ani->nomor_anggota);
        $this->assertSame('2026-03-15', $ani->tanggal_masuk->toDateString());
        $this->assertSame('aktif', $ani->status);

        $andi = Member::where('nik', '3301010202850002')->firstOrFail();
        $this->assertSame('L', $andi->jenis_kelamin);
        $this->assertSame('ANG-2026-0002', $andi->nomor_anggota);
        $this->assertSame('aktif', $andi->status);
        $this->assertNull($andi->tanggal_lahir);
        $this->assertNull($andi->no_hp);

        $this->assertSame(2, Member::count());
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'impor_anggota']);
    }

    public function test_impor_xlsx_menambah_anggota(): void
    {
        $admin = $this->pengguna('super_admin');

        $baris = [
            MemberImportService::KOLOM_TEMPLATE,
            ['3301010303900003', 'Xlsx Impor', 'Cilacap', '1990-03-03', 'L', 'Jl. Melati 2', '003', '004', 'Sukamaju', 'Cilacap Tengah', 'Pedagang', '082222222222', '2026-06-01', 'aktif'],
        ];
        $xlsx = SpreadsheetWriter::xlsx($baris, 'Anggota');
        $berkas = UploadedFile::fake()->createWithContent('anggota.xlsx', $xlsx);

        $this->actingAs($admin)
            ->post('/anggota/impor', ['file' => $berkas])
            ->assertRedirect(route('members.import.form'));

        $this->assertSame(1, session('hasil_impor')['berhasil']);

        $anggota = Member::where('nik', '3301010303900003')->firstOrFail();
        $this->assertSame('Xlsx Impor', $anggota->nama);
        $this->assertSame('ANG-2026-0001', $anggota->nomor_anggota);
        $this->assertSame('2026-06-01', $anggota->tanggal_masuk->toDateString());
    }

    public function test_impor_menolak_format_tidak_didukung(): void
    {
        $admin = $this->pengguna('super_admin');
        $berkas = UploadedFile::fake()->create('anggota.pdf', 20, 'application/pdf');

        $this->actingAs($admin)
            ->from('/anggota/impor')
            ->post('/anggota/impor', ['file' => $berkas])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Member::count());
    }

    public function test_template_impor_dapat_diunduh(): void
    {
        $pengurus = $this->pengguna('pengurus');

        $respon = $this->actingAs($pengurus)->get('/anggota/template');
        $respon->assertOk();

        $tmp = tempnam(sys_get_temp_dir(), 'tpl');
        file_put_contents($tmp, $respon->getContent());
        $baris = SpreadsheetReader::baca($tmp, 'template.xlsx');
        unlink($tmp);

        $this->assertSame(MemberImportService::KOLOM_TEMPLATE, $baris[0]);
        $this->assertCount(2, $baris);

        $csv = $this->actingAs($pengurus)->get('/anggota/template?format=csv');
        $csv->assertOk();
        $this->assertStringContainsString('NIK,Nama', $csv->getContent());
    }

    public function test_pengawas_tidak_bisa_impor_atau_mengunduh_template(): void
    {
        $pengawas = $this->pengguna('pengawas');

        $this->actingAs($pengawas)->get('/anggota/impor')->assertForbidden();
        $this->actingAs($pengawas)->get('/anggota/template')->assertForbidden();
        $this->actingAs($pengawas)->post('/anggota/impor', [])->assertForbidden();
    }

    public function test_spreadsheet_reader_membaca_shared_strings(): void
    {
        // CSV dengan pemisah titik koma (umum di Excel berbahasa Indonesia)
        $tmp = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($tmp, "NIK;Nama\r\n3301010101800001;Siti;Uji\r\n");
        $baris = SpreadsheetReader::baca($tmp, 'data.csv');
        unlink($tmp);

        $this->assertSame(['NIK', 'Nama'], $baris[0]);
        $this->assertSame('3301010101800001', $baris[1][0]);
    }
}
