<?php

namespace Database\Seeders;

use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\LetterTemplate;
use App\Models\LetterType;
use App\Models\OutgoingLetter;
use App\Models\User;
use App\Services\PersuratanNumberGenerator;
use App\Support\Pengaturan;
use App\Support\TeksSurat;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Seeder demo persuratan: 4 template siap pakai, 10 surat keluar dengan
 * status berbeda, dan 6 surat masuk dengan disposisi pada tahun buku berjalan.
 * Deterministik, tanpa Faker.
 */
class PersuratanSeeder extends Seeder
{
    public function run(): void
    {
        LetterType::pastikanDefault();
        LetterTemplate::pastikanDefault();

        $tahun = (int) Pengaturan::get('tahun_buku', now()->year);
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) now()->year;
        }
        if (OutgoingLetter::query()->exists() || IncomingLetter::query()->exists()) {
            return;
        }

        $admin = User::where('username', 'admin')->first();
        $ketua = User::where('role', 'ketua')->where('is_active', true)->first();
        $bendahara = User::where('role', 'bendahara')->where('is_active', true)->first();
        $pengurus = User::where('role', 'pengurus')->where('is_active', true)->first();
        $pengawas = User::where('role', 'pengawas')->where('is_active', true)->first();
        $kasir = User::where('role', 'kasir')->where('is_active', true)->first();

        if (! $admin || ! $ketua) {
            return;
        }

        $nomor = app(PersuratanNumberGenerator::class);
        $jenis = LetterType::all()->keyBy('kode');
        $template = LetterTemplate::all()->keyBy('kode');
        $namaKoperasi = (string) Pengaturan::get('nama_koperasi', 'Koperasi Desa');
        $tempat = (string) (Pengaturan::get('desa') ?: Pengaturan::get('kecamatan') ?: $namaKoperasi);

        $tanggalTahun = function (int $urutan, int $jumlah) use ($tahun): Carbon {
            $bulanMaks = max(1, (int) now()->month);
            $bulan = min($bulanMaks, max(1, (int) ceil((($urutan + 1) / $jumlah) * $bulanMaks)));
            $kandidat = Carbon::create($tahun, $bulan, min(28, 2 + (($urutan * 3) % 26)));
            if ($kandidat->gt(now())) {
                $kandidat = now()->copy();
            }

            return $kandidat;
        };

        $daftarKeluar = [
            ['jenis' => 'undangan', 'tpl' => 'undangan_rapat', 'perihal' => 'Undangan Rapat Anggota Tahunan', 'tipe' => 'anggota', 'tujuan' => 'Seluruh Anggota Koperasi', 'status' => 'terkirim', 'tembusan' => "1. Pengurus Koperasi\n2. Arsip", 'lampiran' => null],
            ['jenis' => 'pemberitahuan', 'tpl' => null, 'perihal' => 'Pemberitahuan Jadwal Setoran Simpanan Wajib', 'tipe' => 'anggota', 'tujuan' => 'Seluruh Anggota Koperasi', 'status' => 'terkirim', 'tembusan' => 'Arsip', 'lampiran' => null],
            ['jenis' => 'surat_tugas', 'tpl' => 'surat_tugas', 'perihal' => 'Surat Tugas Pendampingan UMKM Binaan', 'tipe' => 'pengurus', 'tujuan' => $pengurus?->name ?? 'Budi Santoso', 'status' => 'ditandatangani', 'tembusan' => 'Arsip', 'lampiran' => null],
            ['jenis' => 'surat_keterangan', 'tpl' => 'surat_keterangan', 'perihal' => 'Surat Keterangan Anggota Aktif', 'tipe' => 'anggota', 'tujuan' => 'Slamet Widodo', 'status' => 'terkirim', 'tembusan' => '', 'lampiran' => null],
            ['jenis' => 'surat_pengantar', 'tpl' => 'surat_pengantar', 'perihal' => 'Surat Pengantar Permohonan Kredit Usaha', 'tipe' => 'instansi', 'tujuan' => 'Bank BRI Cabang Cilacap', 'status' => 'diarsipkan', 'tembusan' => 'Arsip', 'lampiran' => null],
            ['jenis' => 'edaran', 'tpl' => null, 'perihal' => 'Edaran Himbauan Administrasi Anggota', 'tipe' => 'anggota', 'tujuan' => 'Seluruh Anggota Koperasi', 'status' => 'terkirim', 'tembusan' => 'Kepala Desa Sukamaju', 'lampiran' => null],
            ['jenis' => 'undangan', 'tpl' => 'undangan_rapat', 'perihal' => 'Undangan Rapat Pengurus Bulanan', 'tipe' => 'pengurus', 'tujuan' => 'Seluruh Pengurus Koperasi', 'status' => 'draf', 'tembusan' => 'Arsip', 'lampiran' => null],
            ['jenis' => 'surat_tugas', 'tpl' => 'surat_tugas', 'perihal' => 'Surat Tugas Pelaksanaan Rapat Anggota Tahunan', 'tipe' => 'pengurus', 'tujuan' => ($bendahara?->name ?? 'Siti Aminah').' dan Sekretaris', 'status' => 'ditandatangani', 'tembusan' => 'Arsip', 'lampiran' => null],
            ['jenis' => 'pemberitahuan', 'tpl' => null, 'perihal' => 'Pemberitahuan Libur Pelayanan Akhir Bulan', 'tipe' => 'lainnya', 'tujuan' => 'Anggota dan Masyarakat Desa Sukamaju', 'status' => 'diarsipkan', 'tembusan' => 'Pengurus Koperasi', 'lampiran' => null],
            ['jenis' => 'surat_keterangan', 'tpl' => 'surat_keterangan', 'perihal' => 'Surat Keterangan Domisili Anggota', 'tipe' => 'instansi', 'tujuan' => 'Kantor Desa Sukamaju', 'status' => 'draf', 'tembusan' => '', 'lampiran' => null],
        ];

        $jumlah = count($daftarKeluar);
        foreach ($daftarKeluar as $i => $d) {
            $tanggal = $tanggalTahun($i, $jumlah);
            $jenisSurat = $jenis->get($d['jenis']) ?? $jenis->first();
            if (! $jenisSurat) {
                continue;
            }

            $isiDasar = '';
            if ($d['tpl'] && ($tpl = $template->get($d['tpl']))) {
                $isiDasar = (string) $tpl->isi;
            }
            if ($isiDasar === '') {
                $isiDasar = '<p>Dengan hormat,</p><p>Sehubungan dengan '.e($d['perihal']).', '.e($namaKoperasi).' menyampaikan pemberitahuan kepada pihak yang dituju.</p><p>Demikian surat ini kami sampaikan. Atas perhatian dan kerja sama yang baik, kami ucapkan terima kasih.</p>';
            }
            $isi = TeksSurat::bersihkan(TeksSurat::gantiPlaceholder($isiDasar, [
                'nama_koperasi' => $namaKoperasi,
                'tempat' => $tempat,
                'tanggal' => tanggal_indo($tanggal),
                'perihal' => $d['perihal'],
                'tujuan' => $d['tujuan'],
            ]));

            $nomorSurat = $nomor->suratKeluar($jenisSurat, $tanggal);
            $status = $d['status'];
            $sudahTtd = in_array($status, ['ditandatangani', 'terkirim', 'diarsipkan'], true);
            $tanggalKirim = in_array($status, ['terkirim', 'diarsipkan'], true)
                ? $tanggal->copy()->addDays(1)->min(now())->toDateString()
                : null;

            OutgoingLetter::create(array_merge($nomorSurat, [
                'tanggal_surat' => $tanggal->toDateString(),
                'jenis' => $jenisSurat->kode,
                'perihal' => $d['perihal'],
                'tujuan_tipe' => $d['tipe'],
                'tujuan' => $d['tujuan'],
                'isi' => $isi,
                'tembusan' => $d['tembusan'] !== '' ? $d['tembusan'] : null,
                'penandatangan_id' => $ketua->id,
                'penandatangan_nama' => $ketua->name,
                'penandatangan_jabatan' => (string) Pengaturan::get('surat_penandatangan_jabatan', 'Ketua Koperasi'),
                'penandatangan_nip' => (string) Pengaturan::get('surat_penandatangan_nip', '') ?: null,
                'status' => $status,
                'tanggal_kirim' => $tanggalKirim,
                'ditandatangani_at' => $sudahTtd ? $tanggal->copy()->setTime(9, 0) : null,
                'ditandatangani_oleh' => $sudahTtd ? $ketua->id : null,
                'arsip_permanen' => $i === 4,
                'retensi_sampai' => $i === 8 ? $tanggal->copy()->addYears(5)->toDateString() : null,
                'created_by' => $admin->id,
            ]));
        }

        $daftarMasuk = [
            ['pengirim' => 'Kantor Desa Sukamaju', 'nomor' => '005/DS-SM/I/'.$tahun, 'perihal' => 'Undangan Musyawarah Desa', 'jenis' => 'undangan', 'ringkasan' => 'Musyawarah desa membahas program pemberdayaan ekonomi masyarakat.', 'status' => 'baru', 'penerima' => $ketua, 'instruksi' => 'Mohon hadir dan siapkan laporan singkat koperasi.'],
            ['pengirim' => 'Dinas Koperasi dan UKM Kab. Cilacap', 'nomor' => '045/DINKOP/II/'.$tahun, 'perihal' => 'Permohonan Laporan Koperasi Triwulan', 'jenis' => 'pemberitahuan', 'ringkasan' => 'Dinas meminta laporan perkembangan koperasi untuk triwulan berjalan.', 'status' => 'diproses', 'penerima' => $bendahara, 'instruksi' => 'Siapkan laporan keuangan dan data anggota.'],
            ['pengirim' => 'Bank BRI Cabang Cilacap', 'nomor' => '120/BRI-CLP/III/'.$tahun, 'perihal' => 'Pemberitahuan Perubahan Persyaratan Rekening', 'jenis' => 'pemberitahuan', 'ringkasan' => 'Pemberitahuan perubahan persyaratan administrasi rekening koperasi.', 'status' => 'selesai', 'penerima' => $bendahara, 'instruksi' => 'Perbarui data rekening dan arsipkan salinan.'],
            ['pengirim' => 'Kecamatan Cilacap Tengah', 'nomor' => '070/KEC-CT/IV/'.$tahun, 'perihal' => 'Undangan Rapat Koordinasi Koperasi', 'jenis' => 'undangan', 'ringkasan' => 'Rapat koordinasi persiapan penilaian koperasi sehat tingkat kecamatan.', 'status' => 'diproses', 'penerima' => $pengurus?->id ? $pengurus : $admin, 'instruksi' => 'Hadiri rapat dan catat hasil koordinasi.'],
            ['pengirim' => 'Koperasi Sekunder Artha Mandiri', 'nomor' => '012/KSM/V/'.$tahun, 'perihal' => 'Penawaran Kerja Sama Pengadaan Sembako', 'jenis' => 'lainnya', 'ringkasan' => 'Penawaran kerja sama penyediaan kebutuhan sembako untuk unit usaha.', 'status' => 'baru', 'penerima' => $pengurus?->id ? $pengurus : $admin, 'instruksi' => 'Pelajari penawaran dan sampaikan hasil kajian.'],
            ['pengirim' => 'Pemerintah Desa Sukamaju', 'nomor' => '140/PEMDES/VI/'.$tahun, 'perihal' => 'Permohonan Salinan Laporan Keuangan', 'jenis' => 'pemberitahuan', 'ringkasan' => 'Permohonan salinan laporan keuangan untuk bahan evaluasi kinerja koperasi.', 'status' => 'selesai', 'penerima' => $bendahara, 'instruksi' => 'Serahkan salinan laporan dan minta tanda terima.'],
        ];

        $jumlahMasuk = count($daftarMasuk);
        foreach ($daftarMasuk as $i => $d) {
            $tanggal = $tanggalTahun($i, $jumlahMasuk);
            $jenisSurat = $jenis->get($d['jenis']);
            $agenda = $nomor->agendaMasuk($tanggal, $jenisSurat);

            $surat = IncomingLetter::create(array_merge($agenda, [
                'tanggal_terima' => $tanggal->toDateString(),
                'jenis_kode' => $d['jenis'],
                'pengirim' => $d['pengirim'],
                'nomor_surat' => $d['nomor'],
                'tanggal_surat' => $tanggal->copy()->subDays(2)->max(Carbon::create($tahun, 1, 1))->toDateString(),
                'perihal' => $d['perihal'],
                'ringkasan' => $d['ringkasan'],
                'status_disposisi' => 'baru',
                'arsip_permanen' => $i === 1,
                'retensi_sampai' => $i === 3 ? $tanggal->copy()->addYears(3)->toDateString() : null,
                'created_by' => $admin->id,
            ]));

            $penerima = $d['penerima'];
            if (! $penerima) {
                continue;
            }

            LetterDisposition::create([
                'incoming_letter_id' => $surat->id,
                'penerima_id' => $penerima->id,
                'instruksi' => $d['instruksi'],
                'status' => $d['status'],
                'catatan' => $d['status'] === 'selesai' ? 'Sudah ditindaklanjuti dan diarsipkan.' : null,
                'created_by' => $ketua->id,
            ]);

            // Satu surat memiliki riwayat disposisi bertahap.
            if ($i === 5 && $pengawas) {
                LetterDisposition::create([
                    'incoming_letter_id' => $surat->id,
                    'penerima_id' => $pengawas->id,
                    'instruksi' => 'Diperiksa sebagai bahan pengawasan pengurus.',
                    'status' => 'selesai',
                    'catatan' => 'Sesuai dengan laporan yang diserahkan.',
                    'created_by' => $ketua->id,
                ]);
            }

            $surat->sinkronStatusDisposisi();
        }
    }
}
