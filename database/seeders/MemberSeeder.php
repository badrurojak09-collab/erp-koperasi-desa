<?php

namespace Database\Seeders;

use App\Models\Loan;
use App\Models\Member;
use App\Models\User;
use App\Services\LoanService;
use App\Services\MemberNumberGenerator;
use App\Services\PenutupanService;
use App\Services\SavingsService;
use App\Support\ActivityLogger;
use App\Support\Pengaturan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data demo koperasi desa yang wajar. Sepenuhnya deterministik (tanpa Faker)
 * sehingga hasil seeder selalu sama.
 */
class MemberSeeder extends Seeder
{
    public function run(): void
    {
        $pengurus = User::where('username', 'pengurus')->first();
        $kasir = User::where('username', 'kasir')->first();
        $bendahara = User::where('username', 'bendahara')->first();
        $ketua = User::where('username', 'ketua')->first();
        $admin = User::where('username', 'admin')->first();

        $generator = app(MemberNumberGenerator::class);
        $simpanan = app(SavingsService::class);

        $namaLaki = [
            'Slamet Widodo', 'Bambang Sutrisno', 'Agus Setiawan', 'Dedi Kurniawan',
            'Eko Prasetyo', 'Fajar Nugroho', 'Gunawan Saputra', 'Hendra Wijaya',
            'Imam Syafii', 'Joko Susilo', 'Kurniawan Adi', 'Lukman Hakim',
            'Mulyadi', 'Nur Hidayat', 'Oman Suherman', 'Pandu Wicaksono',
            'Rahmat Hidayat', 'Sugeng Riyanto', 'Taufik Hidayat', 'Usman Harun',
            'Wawan Setiawan', 'Yanto Supriono', 'Zaenal Arifin', 'Rudi Hartono',
        ];
        $namaPerempuan = [
            'Siti Aminah', 'Dewi Lestari', 'Rina Marlina', 'Yuli Astuti',
            'Ratna Sari', 'Endang Sulistyowati', 'Fitri Handayani', 'Sri Wahyuni',
            'Nur Aini', 'Lilis Suryani', 'Tri Wulandari', 'Wiwit Rahayu',
            'Anik Zulaikha', 'Dwi Kartika', 'Eka Puspitasari', 'Idah Faridah',
            'Kartini', 'Lastri Aningsih', 'Murni Asih', 'Ningsih Rahayu',
            'Puji Hastuti', 'Retno Wulandari', 'Sumiati', 'Tuti Alawiyah',
        ];
        $pekerjaan = [
            'Petani', 'Petani', 'Pedagang', 'Buruh Tani', 'Karyawan Swasta',
            'Guru', 'Perangkat Desa', 'Nelayan', 'Wiraswasta', 'Peternak',
            'Ibu Rumah Tangga', 'Ojek Daring', 'PNS', 'Tukang', 'Pengrajin',
        ];
        $desaList = ['Sukamaju', 'Sukamaju', 'Sukamaju', 'Sukamakmur', 'Mekarsari'];
        $alamatList = ['Dusun Krajan', 'Dusun Sawahan', 'Dusun Ngelo', 'Dusun Karang', 'Perum Griya Asri'];

        $simpananPokok = (float) Pengaturan::angka('simpanan_pokok');
        $simpananWajib = (float) Pengaturan::angka('simpanan_wajib');

        $members = [];
        $batasWajib = now()->startOfMonth();

        for ($i = 0; $i < 48; $i++) {
            $laki = $i % 2 === 0;
            $nama = $laki ? $namaLaki[intdiv($i, 2)] : $namaPerempuan[intdiv($i, 2)];

            $tahunLahir = 1968 + (($i * 7) % 33);
            $bulanLahir = 1 + (($i * 5) % 12);
            $hariLahir = 1 + (($i * 3) % 27);
            $tanggalLahir = Carbon::create($tahunLahir, $bulanLahir, $hariLahir);

            $hariNik = $laki ? $hariLahir : $hariLahir + 40;
            $nik = '330101'.sprintf('%02d%02d%02d', $hariNik, $bulanLahir, $tahunLahir % 100).sprintf('%04d', $i + 1);

            $tahunMasuk = match (true) {
                $i < 14 => 2022,
                $i < 26 => 2023,
                $i < 36 => 2024,
                $i < 43 => 2025,
                default => 2026,
            };
            $bulanMasuk = 1 + ($i % 12);
            $tanggalMasuk = Carbon::create($tahunMasuk, $bulanMasuk, 1 + (($i * 4) % 27));

            $status = $i % 13 === 0 ? 'nonaktif' : 'aktif';

            $members[$i] = $generator->buat([
                'nik' => $nik,
                'nama' => $nama,
                'tempat_lahir' => 'Cilacap',
                'tanggal_lahir' => $tanggalLahir->toDateString(),
                'jenis_kelamin' => $laki ? 'L' : 'P',
                'alamat' => $alamatList[$i % 5].' No. '.($i + 1),
                'rt' => sprintf('%03d', 1 + ($i % 6)),
                'rw' => sprintf('%03d', 1 + (intdiv($i, 6) % 4)),
                'desa' => $desaList[$i % 5],
                'kecamatan' => 'Cilacap Tengah',
                'pekerjaan' => $pekerjaan[$i % count($pekerjaan)],
                'no_hp' => '0812'.str_pad((string) (34000000 + $i * 137), 8, '0', STR_PAD_LEFT),
                'tanggal_masuk' => $tanggalMasuk->toDateString(),
                'status' => $status,
                'created_by' => $pengurus?->id,
            ]);

            // Simpanan pokok (sekali saat masuk)
            $simpanan->catat([
                'member_id' => $members[$i]->id,
                'jenis' => 'pokok',
                'jumlah' => $simpananPokok,
                'tanggal' => $tanggalMasuk->toDateString(),
                'keterangan' => 'Setoran simpanan pokok',
            ], $kasir?->id);

            // Simpanan wajib bulanan (maksimal 12 bulan terakhir agar data ringkas)
            $mulaiWajib = $tanggalMasuk->copy()->startOfMonth();
            $batasMinimal = now()->startOfMonth()->subMonths(11);
            if ($mulaiWajib->lt($batasMinimal)) {
                $mulaiWajib = $batasMinimal->copy();
            }

            $akhirWajib = $status === 'nonaktif'
                ? $tanggalMasuk->copy()->addMonths(8)->startOfMonth()
                : $batasWajib->copy();

            $bulan = $mulaiWajib->copy();
            while ($bulan->lte($akhirWajib)) {
                $simpanan->catat([
                    'member_id' => $members[$i]->id,
                    'jenis' => 'wajib',
                    'jumlah' => $simpananWajib,
                    'tanggal' => $bulan->copy()->day(min(10, $bulan->daysInMonth))->toDateString(),
                    'keterangan' => 'Simpanan wajib '.bulan_tahun_indo($bulan),
                ], $bendahara?->id);
                $bulan->addMonth();
            }

            // Sebagian anggota aktif memiliki simpanan sukarela
            if ($status === 'aktif' && $i > 0 && $i % 4 === 0) {
                $simpanan->catat([
                    'member_id' => $members[$i]->id,
                    'jenis' => 'sukarela',
                    'jumlah' => 150000 + (($i % 3) * 50000),
                    'tanggal' => now()->subMonths(2)->day(15)->toDateString(),
                    'keterangan' => 'Setoran tunai simpanan sukarela',
                ], $kasir?->id);
            }

            // Sebagian anggota aktif memiliki simpanan sukarela dan pernah menariknya
            if ($status === 'aktif' && $i > 0 && $i % 9 === 0) {
                if ($i % 4 !== 0) {
                    $simpanan->catat([
                        'member_id' => $members[$i]->id,
                        'jenis' => 'sukarela',
                        'jumlah' => 100000,
                        'tanggal' => now()->subMonths(3)->day(12)->toDateString(),
                        'keterangan' => 'Setoran tunai simpanan sukarela',
                    ], $kasir?->id);
                }

                $simpanan->catat([
                    'member_id' => $members[$i]->id,
                    'jenis' => 'penarikan',
                    'jumlah' => 75000,
                    'tanggal' => now()->subMonth()->day(18)->toDateString(),
                    'keterangan' => 'Penarikan simpanan sukarela',
                ], $kasir?->id);
            }
        }

        $this->seedPinjaman($members, $bendahara?->id, $kasir?->id, $ketua?->id);

        // Demo anggota keluar: 1 anggota aktif tanpa pinjaman ditutup keanggotaannya lewat wizard.
        $calonKeluar = collect($members)->first(fn (Member $m) => $m->status === 'aktif' && ! $m->loans()->exists() && $m->id !== ($members[0]->id ?? null));
        if ($calonKeluar && ($bendahara?->id || $ketua?->id)) {
            app(PenutupanService::class)->tutup($calonKeluar, [
                'tanggal' => now()->toDateString(),
                'potongan' => 0,
                'potongan_keterangan' => null,
                'metode' => 'tunai',
                'alasan' => 'Pindah domisili keluar desa',
            ], $bendahara?->id ?? $ketua?->id);
        }

        $this->seedAktivitas($members, $admin?->id, $pengurus?->id, $bendahara?->id, $kasir?->id);
    }

    /**
     * Pinjaman demo dengan status berbeda: berjalan normal, berjalan menunggak,
     * bunga efektif, lunas, diajukan, diperiksa, dan ditolak. Semua lewat LoanService.
     *
     * @param  array<int, Member>  $members
     */
    protected function seedPinjaman(array $members, ?int $bendaharaId, ?int $kasirId, ?int $ketuaId): void
    {
        $layanan = app(LoanService::class);
        $keperluan = [
            'Modal usaha', 'Biaya pendidikan anak', 'Renovasi rumah', 'Pembelian sepeda motor',
            'Biaya pengobatan', 'Tambahan modal dagang', 'Biaya panen', 'Modal ternak kambing',
        ];
        $bunga = (float) Pengaturan::angka('bunga_pinjaman_default');
        $petugas = $bendaharaId ?? $kasirId ?? $ketuaId;
        $pengaju = $kasirId ?? $petugas;
        if (! $petugas || ! $pengaju) {
            return;
        }

        $aktif = array_values(array_filter($members, fn (Member $m) => $m->status === 'aktif'));
        if (count($aktif) < 8) {
            return;
        }

        $tanggal = fn (int $bulanLalu, int $hari = 5) => now()->startOfMonth()->subMonths($bulanLalu)->day($hari)->startOfDay();

        // 1) Berjalan normal, bunga flat, 3 angsuran pertama sudah lunas.
        $this->buatPinjamanDemo($layanan, $aktif[0], [
            'pokok' => 3000000, 'tenor_bulan' => 12, 'jenis_bunga' => 'flat',
            'tujuan' => $keperluan[0], 'agunan' => 'BPKB sepeda motor',
            'mulai' => $tanggal(4), 'bayar_ke' => 3,
            'diajukan' => $tanggal(4, 1), 'petugas' => $petugas, 'pengaju' => $pengaju, 'bendahara' => $bendaharaId, 'ketua' => $ketuaId,
        ], $bunga);

        // 2) Berjalan dengan tunggakan: baru bayar 2 angsuran, sisanya lewat jatuh tempo.
        $this->buatPinjamanDemo($layanan, $aktif[1], [
            'pokok' => 5000000, 'tenor_bulan' => 12, 'jenis_bunga' => 'flat',
            'tujuan' => $keperluan[1], 'agunan' => 'Sertifikat tanah',
            'mulai' => $tanggal(5), 'bayar_ke' => 2,
            'diajukan' => $tanggal(5, 1), 'petugas' => $petugas, 'pengaju' => $pengaju, 'bendahara' => $bendaharaId, 'ketua' => $ketuaId,
        ], $bunga);

        // 3) Berjalan dengan bunga efektif (menurun), 2 angsuran lunas.
        $pinjamanEfektif = $this->buatPinjamanDemo($layanan, $aktif[2], [
            'pokok' => 4000000, 'tenor_bulan' => 12, 'jenis_bunga' => 'efektif',
            'tujuan' => $keperluan[2], 'agunan' => 'Sertifikat rumah',
            'mulai' => $tanggal(3), 'bayar_ke' => 2,
            'diajukan' => $tanggal(3, 1), 'petugas' => $petugas, 'pengaju' => $pengaju, 'bendahara' => $bendaharaId, 'ketua' => $ketuaId,
        ], $bunga);

        // 4) Lunas: tenor 6 bulan, semua angsuran sudah dibayar.
        $pinjamanLunas = $this->buatPinjamanDemo($layanan, $aktif[3], [
            'pokok' => 2000000, 'tenor_bulan' => 6, 'jenis_bunga' => 'flat',
            'tujuan' => $keperluan[3], 'agunan' => null,
            'mulai' => $tanggal(7), 'bayar_ke' => 6,
            'diajukan' => $tanggal(7, 1), 'petugas' => $petugas, 'pengaju' => $pengaju, 'bendahara' => $bendaharaId, 'ketua' => $ketuaId,
        ], $bunga);

        // 5) Berjalan normal dengan sebagian pembayaran di angsuran pertama.
        $this->buatPinjamanDemo($layanan, $aktif[4], [
            'pokok' => 1500000, 'tenor_bulan' => 10, 'jenis_bunga' => 'flat',
            'tujuan' => $keperluan[4], 'agunan' => null,
            'mulai' => $tanggal(2), 'bayar_ke' => 1,
            'diajukan' => $tanggal(2, 1), 'petugas' => $petugas, 'pengaju' => $pengaju, 'bendahara' => $bendaharaId, 'ketua' => $ketuaId,
        ], $bunga);

        // 6) Pengajuan baru, belum diperiksa.
        $layanan->ajukan([
            'member_id' => $aktif[5]->id, 'pokok' => 2500000, 'tenor_bulan' => 12,
            'jenis_bunga' => 'flat', 'bunga_persen' => $bunga,
            'tanggal_pengajuan' => now()->subDays(2)->toDateString(),
            'tujuan' => $keperluan[5], 'agunan' => null,
            'keterangan' => 'Menunggu pemeriksaan bendahara',
        ], $pengaju);

        // 7) Pengajuan sudah diperiksa bendahara, menunggu keputusan ketua.
        $diperiksa = $layanan->ajukan([
            'member_id' => $aktif[6]->id, 'pokok' => 3500000, 'tenor_bulan' => 18,
            'jenis_bunga' => 'flat', 'bunga_persen' => $bunga,
            'tanggal_pengajuan' => now()->subDay()->toDateString(),
            'tujuan' => $keperluan[6], 'agunan' => 'BPKB mobil',
        ], $pengaju);
        if ($bendaharaId) {
            $layanan->periksa($diperiksa, $bendaharaId, 'Data dan agunan sudah sesuai.');
        }

        // 8) Pengajuan ditolak ketua dengan alasan.
        $ditolak = $layanan->ajukan([
            'member_id' => $aktif[7]->id, 'pokok' => 6000000, 'tenor_bulan' => 24,
            'jenis_bunga' => 'flat', 'bunga_persen' => $bunga,
            'tanggal_pengajuan' => now()->subDays(4)->toDateString(),
            'tujuan' => $keperluan[7], 'agunan' => null,
        ], $pengaju);
        if ($bendaharaId) {
            $layanan->periksa($ditolak, $bendaharaId);
        }
        if ($ketuaId) {
            $layanan->tolak($ditolak, 'Kemampuan angsuran belum memadai.', $ketuaId);
        }

        if (! $ketuaId || ! $bendaharaId) {
            return;
        }

        // 9) Pinjaman dicairkan bertahap: disetujui bertahap lalu 2 kali pencairan.
        $pinjamanBertahap = $layanan->ajukan([
            'member_id' => $aktif[8]->id, 'pokok' => 3000000, 'tenor_bulan' => 12,
            'jenis_bunga' => 'flat', 'bunga_persen' => $bunga,
            'tanggal_pengajuan' => $tanggal(1, 1)->toDateString(),
            'tujuan' => $keperluan[0], 'agunan' => null,
        ], $pengaju);
        $layanan->periksa($pinjamanBertahap, $bendaharaId, 'Disetujui dengan pencairan bertahap.');
        $pinjamanBertahap = $layanan->setujui($pinjamanBertahap, $tanggal(1, 5), $ketuaId, 'Cair bertahap sesuai kebutuhan.', 'bertahap');
        $layanan->catatPencairan($pinjamanBertahap, [
            'tanggal' => $tanggal(1, 10)->toDateString(),
            'jumlah' => 1500000,
            'metode' => 'tunai',
            'keterangan' => 'Pencairan tahap 1 untuk modal usaha',
        ], $bendaharaId);
        $layanan->catatPencairan($pinjamanBertahap, [
            'tanggal' => now()->subDays(2)->toDateString(),
            'jumlah' => 1000000,
            'metode' => 'transfer',
            'keterangan' => 'Pencairan tahap 2 untuk tambahan modal',
        ], $bendaharaId);

        // 10) Dua agunan pada pinjaman lunas, satu agunan dialihkan ke pinjaman lain.
        if ($pinjamanLunas) {
            $agunanTanah = $layanan->tambahAgunan($pinjamanLunas, [
                'nama' => 'Sertifikat Tanah No. 112/Sukamaju',
                'jenis' => 'Tanah',
                'estimasi_nilai' => 15000000,
                'nomor_bukti' => 'SHM-112',
                'keterangan' => 'Sawah 1.200 m2 atas nama anggota',
            ], $bendaharaId);
            $agunanMotor = $layanan->tambahAgunan($pinjamanLunas, [
                'nama' => 'BPKB Sepeda Motor Honda Beat',
                'jenis' => 'Kendaraan',
                'estimasi_nilai' => 8000000,
                'nomor_bukti' => 'BPKB-2026-0912',
                'keterangan' => 'Kendaraan operasional harian anggota',
            ], $bendaharaId);

            $layanan->alihkanAgunan($agunanMotor, $pinjamanBertahap, [
                'tanggal' => now()->subDay()->toDateString(),
                'alasan' => 'Pengalihan agunan untuk jaminan tambahan pinjaman yang masih berjalan',
                'catatan' => 'Dialihkan ke pinjaman anggota lain dengan persetujuan pemilik agunan',
            ], $bendaharaId);
        }

        // 11) Satu restrukturisasi pinjaman aktif yang sudah disetujui ketua.
        if ($pinjamanEfektif) {
            $restrukturisasi = $layanan->ajukanRestrukturisasi($pinjamanEfektif, [
                'tanggal' => now()->toDateString(),
                'tenor_bulan' => 15,
                'jenis_bunga' => 'efektif',
                'bunga_persen' => $bunga,
                'alasan' => 'Penyesuaian tenor karena panen mundur',
                'catatan' => 'Angsuran dikecilkan agar kemampuan bayar tetap terjaga',
            ], $bendaharaId);
            $layanan->setujuiRestrukturisasi($restrukturisasi, $ketuaId);
        }
    }

    /**
     * @param  array<string, mixed>  $opsi
     */
    protected function buatPinjamanDemo(LoanService $layanan, Member $member, array $opsi, float $bunga): ?Loan
    {
        $pinjaman = $layanan->ajukan([
            'member_id' => $member->id,
            'pokok' => $opsi['pokok'],
            'tenor_bulan' => $opsi['tenor_bulan'],
            'jenis_bunga' => $opsi['jenis_bunga'],
            'bunga_persen' => $bunga,
            'tanggal_pengajuan' => $opsi['diajukan']->toDateString(),
            'tujuan' => $opsi['tujuan'],
            'agunan' => $opsi['agunan'],
        ], $opsi['pengaju']);

        if ($opsi['bendahara']) {
            $layanan->periksa($pinjaman, $opsi['bendahara']);
        }
        if (! $opsi['ketua']) {
            return null;
        }

        $pinjaman = $layanan->setujui($pinjaman, $opsi['mulai'], $opsi['ketua']);
        $jadwal = $pinjaman->installments()->get();

        for ($k = 0; $k < (int) $opsi['bayar_ke'] && $k < $jadwal->count(); $k++) {
            $ins = $jadwal[$k];
            $tanggalBayar = Carbon::parse($ins->tanggal_jatuh_tempo)->toDateString();
            $layanan->catatPembayaran($pinjaman, [
                'jenis' => 'angsuran',
                'tanggal_bayar' => $tanggalBayar,
                'jumlah' => (float) $ins->total,
                'keterangan' => 'Angsuran ke-'.$ins->ke.' dibayar tunai',
            ], $opsi['petugas']);
        }

        return $pinjaman->fresh();
    }

    /**
     * @param  array<int, Member>  $members
     */
    protected function seedAktivitas(array $members, ?int $adminId, ?int $pengurusId, ?int $bendaharaId, ?int $kasirId): void
    {
        $terakhir = $members[count($members) - 1] ?? null;
        $contoh = $members[8] ?? null;

        $catatan = [
            ['catat_simpanan', 'Mencatat simpanan wajib massal 42 transaksi, total Rp 840.000 (0 dilewati)', $bendaharaId, now()->subHours(5)],
            ['login', 'Masuk ke aplikasi', $adminId, now()->subHour()],
            ['tambah_anggota', 'Menambah anggota '.($terakhir?->nama ?? 'Anggota').' ('.($terakhir?->nomor_anggota ?? '-').')', $pengurusId, now()->subHours(2)],
            ['login', 'Masuk ke aplikasi', $bendaharaId, now()->subHours(4)],
            ['ubah_pengaturan', 'Memperbarui pengaturan koperasi', $bendaharaId, now()->subDay()],
            ['impor_anggota', 'Mengimpor 12 anggota dari berkas anggota-sukamaju.xlsx', $kasirId, now()->subDays(2)],
            ['ubah_anggota', 'Mengubah data anggota '.($contoh?->nama ?? 'Anggota').' ('.($contoh?->nomor_anggota ?? '-').')', $pengurusId, now()->subDays(3)],
        ];

        foreach ($catatan as [$aksi, $deskripsi, $userId, $waktu]) {
            $log = ActivityLogger::catat($aksi, $deskripsi, null, $userId);
            $log->forceFill(['created_at' => $waktu, 'updated_at' => $waktu])->save();
        }
    }
}
