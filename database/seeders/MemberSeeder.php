<?php

namespace Database\Seeders;

use App\Models\Loan;
use App\Models\Member;
use App\Models\User;
use App\Services\MemberNumberGenerator;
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

            $status = match (true) {
                $i % 13 === 0 => 'nonaktif',
                $i % 17 === 0 => 'keluar',
                default => 'aktif',
            };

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

            $akhirWajib = match ($status) {
                'keluar' => $tanggalMasuk->copy()->addMonths(4)->startOfMonth(),
                'nonaktif' => $tanggalMasuk->copy()->addMonths(8)->startOfMonth(),
                default => $batasWajib->copy(),
            };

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

        $this->seedPinjaman($members, $bendahara?->id, $kasir?->id);
        $this->seedAktivitas($members, $admin?->id, $pengurus?->id, $bendahara?->id, $kasir?->id);
    }

    /**
     * @param  array<int, Member>  $members
     */
    protected function seedPinjaman(array $members, ?int $bendaharaId, ?int $kasirId): void
    {
        $pokokList = [2000000, 3000000, 5000000, 1500000, 4000000, 2500000, 6000000, 3500000];
        $tenorList = [6, 12, 12, 18, 24, 10, 12, 24];
        $keperluan = [
            'Modal usaha', 'Biaya pendidikan anak', 'Renovasi rumah', 'Pembelian sepeda motor',
            'Biaya pengobatan', 'Tambahan modal dagang', 'Biaya panen',
        ];
        $bunga = (float) Pengaturan::angka('bunga_pinjaman_default');

        $n = 0;
        foreach ($members as $i => $member) {
            if ($i % 3 !== 0 || $member->status !== 'aktif') {
                continue;
            }

            $pokok = (float) $pokokList[$n % count($pokokList)];
            $tanggalAkad = now()->startOfMonth()->subMonths(5 - ($n % 6))->day(5 + ($n % 10));
            $lunas = $n % 5 === 4;
            $porsiSisa = 0.35 + (($n % 4) * 0.15); // 0.35 sampai 0.80

            Loan::create([
                'member_id' => $member->id,
                'nomor_pinjaman' => 'PIN-'.$tanggalAkad->year.'-'.str_pad((string) ($n + 1), 4, '0', STR_PAD_LEFT),
                'pokok' => $pokok,
                'bunga_persen' => $bunga,
                'tenor_bulan' => $tenorList[$n % count($tenorList)],
                'sisa_pokok' => $lunas ? 0 : round($pokok * $porsiSisa, -4),
                'status' => $lunas ? 'lunas' : 'berjalan',
                'tanggal_akad' => $tanggalAkad->toDateString(),
                'keterangan' => $keperluan[$n % count($keperluan)],
                'created_by' => $n % 2 === 0 ? $bendaharaId : $kasirId,
            ]);

            $n++;
        }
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
