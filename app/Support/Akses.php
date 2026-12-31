<?php

namespace App\Support;

class Akses
{
    /**
     * Daftar izin dikelompokkan per modul untuk matriks izin.
     *
     * @return array<string, array<string, string>>
     */
    public static function grupIzin(): array
    {
        $kelompok = [
            'Dasbor' => ['dashboard.view'],
            'Anggota' => ['members.'],
            'Simpanan' => ['savings.'],
            'Pinjaman' => ['loans.'],
            'Akuntansi' => ['accounting.'],
            'Kas & Bank' => ['cashbank.'],
            'Inventaris Kantor' => ['inventory.'],
            'Unit Usaha' => ['business.', 'umkm.'],
            'Aset' => ['assets.'],
            'Persuratan' => ['letters.'],
            'Penggajian' => ['payroll.'],
            'Laporan' => ['reports.', 'wa.'],
            'Pengguna' => ['users.', 'roles.', 'logs.'],
            'Pengaturan' => ['settings.', 'backup.'],
        ];

        $hasil = [];
        $terpakai = [];

        foreach (config('akses.izin', []) as $kode => $label) {
            foreach ($kelompok as $nama => $awalan) {
                $cocok = false;
                foreach ($awalan as $awal) {
                    if ($kode === $awal || (str_ends_with($awal, '.') && str_starts_with($kode, $awal))) {
                        $cocok = true;
                        break;
                    }
                }
                if ($cocok) {
                    $hasil[$nama][$kode] = $label;
                    $terpakai[$kode] = true;
                    break;
                }
            }
        }

        foreach (config('akses.izin', []) as $kode => $label) {
            if (! isset($terpakai[$kode])) {
                $hasil['Pengaturan'][$kode] = $label;
            }
        }

        return array_filter($hasil);
    }

    /**
     * Izin yang tidak boleh dicabut dari peran yang sudah memilikinya.
     *
     * @return array<int, string>
     */
    public static function izinTerlindungi(): array
    {
        $mentah = Pengaturan::get('users_protected_permissions', 'users.manage,roles.manage,logs.view,logs.delete');
        if (is_array($mentah)) {
            $daftar = $mentah;
        } else {
            $daftar = explode(',', (string) $mentah);
        }

        $valid = array_keys(config('akses.izin', []));

        return array_values(array_unique(array_intersect(array_map('trim', $daftar), $valid)));
    }

    /**
     * Pertahankan izin terlindungi yang sudah dimiliki peran.
     *
     * @param  array<int, string>  $lama
     * @param  array<int, string>  $baru
     * @return array<int, string>
     */
    public static function jagaIzinTerlindungi(array $lama, array $baru): array
    {
        $baru = array_values(array_unique(array_intersect($baru, array_keys(config('akses.izin', [])))));

        foreach (static::izinTerlindungi() as $izin) {
            if (in_array($izin, $lama, true) && ! in_array($izin, $baru, true)) {
                $baru[] = $izin;
            }
        }

        return array_values(array_unique($baru));
    }
}
