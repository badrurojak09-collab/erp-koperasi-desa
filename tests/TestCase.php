<?php

namespace Tests;

use App\Models\Member;
use App\Models\User;
use App\Services\MemberNumberGenerator;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected static int $urutan = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // Pengaturan menyimpan cache di memori statis; bersihkan agar tiap test terisolasi.
        Pengaturan::lupakan();
    }

    protected function pengguna(string $role = 'super_admin', array $atribut = []): User
    {
        static::$urutan++;
        $acak = Str::lower(Str::random(5));

        return User::create(array_merge([
            'name' => 'Pengguna '.$role.' '.static::$urutan,
            'username' => $role.'_'.static::$urutan.'_'.$acak,
            'email' => $role.'_'.static::$urutan.'_'.$acak.'@koperasi.test',
            'password' => 'Koperasi123!',
            'role' => $role,
            'is_active' => true,
        ], $atribut));
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    protected function anggota(array $atribut = []): Member
    {
        static::$urutan++;
        $nik = '3301'.str_pad((string) (900000000000 + static::$urutan), 12, '0', STR_PAD_LEFT);

        return app(MemberNumberGenerator::class)->buat(array_merge([
            'nik' => $nik,
            'nama' => 'Anggota Uji '.static::$urutan,
            'tempat_lahir' => 'Cilacap',
            'tanggal_lahir' => '1990-01-15',
            'jenis_kelamin' => 'L',
            'alamat' => 'Dusun Krajan No. 1',
            'rt' => '001',
            'rw' => '002',
            'desa' => 'Sukamaju',
            'kecamatan' => 'Cilacap Tengah',
            'pekerjaan' => 'Petani',
            'no_hp' => '081234567890',
            'tanggal_masuk' => '2026-01-10',
            'status' => 'aktif',
        ], $atribut));
    }

    /**
     * Data anggota valid untuk dikirim lewat HTTP.
     *
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    protected function dataAnggotaValid(array $ubah = []): array
    {
        static::$urutan++;
        $nik = '3301'.str_pad((string) (800000000000 + static::$urutan), 12, '0', STR_PAD_LEFT);

        return array_merge([
            'nik' => $nik,
            'nama' => 'Anggota Baru '.static::$urutan,
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Cilacap',
            'tanggal_lahir' => '1992-02-20',
            'alamat' => 'Dusun Sawahan No. 3',
            'rt' => '002',
            'rw' => '003',
            'desa' => 'Sukamaju',
            'kecamatan' => 'Cilacap Tengah',
            'pekerjaan' => 'Pedagang',
            'no_hp' => '081298765432',
            'tanggal_masuk' => '2026-03-15',
            'status' => 'aktif',
            'catatan' => '',
        ], $ubah);
    }

    /**
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    protected function dataPengaturanValid(array $ubah = []): array
    {
        return array_merge([
            'nama_koperasi' => 'Koperasi Desa Sukamaju Sejahtera',
            'alamat' => 'Jl. Raya Sukamaju No. 12',
            'desa' => 'Sukamaju',
            'kecamatan' => 'Cilacap Tengah',
            'kabupaten' => 'Cilacap',
            'provinsi' => 'Jawa Tengah',
            'kode_pos' => '53223',
            'telepon' => '(0282) 123456',
            'email' => 'koperasi@sukamaju.desa.id',
            'badan_hukum_nama' => 'Kementerian Hukum dan HAM RI',
            'badan_hukum_nomor' => 'AHU-0012345.AH.01.31.TAHUN 2024',
            'tanggal_berdiri' => '2024-03-12',
            'ketua_nama' => 'H. Slamet Riyadi',
            'bendahara_nama' => 'Siti Aminah',
            'sekretaris_nama' => 'Rudi Hartono',
            'tahun_buku' => '2026',
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2026-12-31',
            'simpanan_pokok' => '100000',
            'simpanan_wajib' => '20000',
            'bunga_pinjaman_default' => '12',
            'denda_keterlambatan_tipe' => 'persen',
            'denda_keterlambatan_persen' => '1',
            'denda_keterlambatan_nominal' => '2000',
            'shu_jasa_anggota' => '20',
            'shu_jasa_modal' => '20',
            'shu_cadangan' => '30',
            'shu_pengurus' => '10',
            'shu_pegawai' => '5',
            'shu_pembangunan' => '5',
            'shu_sosial' => '10',
            'tema' => 'krem',
            'warna_aksen' => 'hutan',
        ], $ubah);
    }
}
