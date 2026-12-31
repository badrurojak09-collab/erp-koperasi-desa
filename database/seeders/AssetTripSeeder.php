<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetTrip;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\AssetNumberGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Seeder demo riwayat perjalanan kendaraan: 3 perjalanan selesai dan 1 masih di jalan.
 */
class AssetTripSeeder extends Seeder
{
    public function run(): void
    {
        $bendahara = User::where('username', 'bendahara')->first();
        $ketua = User::where('role', 'ketua')->first();
        $kasir = User::where('username', 'kasir')->first();
        $pengurus = User::where('role', 'pengurus')->first();

        $kendaraan = Asset::query()->where('nama', 'Sepeda Motor Operasional')->first();
        if (! $bendahara || ! $kendaraan || AssetTrip::query()->exists()) {
            return;
        }

        $tahun = (int) now()->year;
        $tanggal = function (int $hariLalu) use ($tahun): string {
            $t = now()->subDays($hariLalu);
            if ((int) $t->year < $tahun) {
                $t = now()->startOfYear();
            }

            return $t->toDateString();
        };

        $nomor = app(AssetNumberGenerator::class);
        $ketuaNama = $ketua?->name ?? 'H. Slamet Riyadi';
        $managerNama = $bendahara->name;
        $driverPengurus = $pengurus?->name ?? 'Budi Santoso';
        $driverKasir = $kasir?->name ?? 'Dewi Lestari';

        $daftar = [
            [
                'hari' => 12, 'jam_keluar' => '08:00', 'tanggal_kembali' => $tanggal(12), 'jam_kembali' => '11:30',
                'tujuan' => 'Cilacap Kota', 'keperluan' => 'Antar barang pesanan anggota ke Toko Sembako',
                'driver_nama' => $driverPengurus, 'km_berangkat' => 12480, 'km_kembali' => 12512,
                'biaya' => 50000, 'keterangan' => 'Barang pesanan lengkap diterima toko', 'status' => 'selesai',
            ],
            [
                'hari' => 8, 'jam_keluar' => '09:15', 'tanggal_kembali' => $tanggal(8), 'jam_kembali' => '13:00',
                'tujuan' => 'Bank BRI Cilacap', 'keperluan' => 'Ambil dana dan setor kas unit usaha',
                'driver_nama' => $driverKasir, 'km_berangkat' => 12512, 'km_kembali' => 12540,
                'biaya' => 45000, 'keterangan' => 'Setoran kas unit usaha', 'status' => 'selesai',
            ],
            [
                'hari' => 4, 'jam_keluar' => '07:30', 'tanggal_kembali' => $tanggal(4), 'jam_kembali' => '12:15',
                'tujuan' => 'Kecamatan Cilacap Tengah', 'keperluan' => 'Rapat koordinasi pengurus koperasi',
                'driver_nama' => $driverPengurus, 'km_berangkat' => 12540, 'km_kembali' => 12558,
                'biaya' => 30000, 'keterangan' => 'Rapat koordinasi RAT', 'status' => 'selesai',
            ],
            [
                'hari' => 0, 'jam_keluar' => '08:00', 'tanggal_kembali' => null, 'jam_kembali' => null,
                'tujuan' => 'Pasar Wage Cilacap', 'keperluan' => 'Antar barang kerajinan UMKM binaan',
                'driver_nama' => $driverKasir, 'km_berangkat' => 12558, 'km_kembali' => null,
                'biaya' => null, 'keterangan' => 'Kendaraan masih di jalan', 'status' => 'jalan',
            ],
        ];

        $akuntansi = app(AccountingService::class);

        foreach ($daftar as $d) {
            $tanggalKeluar = $tanggal($d['hari']);
            $jarak = ($d['km_berangkat'] !== null && $d['km_kembali'] !== null)
                ? round((float) $d['km_kembali'] - (float) $d['km_berangkat'], 2)
                : null;

            $trip = AssetTrip::create([
                'asset_id' => $kendaraan->id,
                'nomor' => $nomor->suratJalan((int) substr($tanggalKeluar, 0, 4)),
                'tanggal_keluar' => $tanggalKeluar,
                'jam_keluar' => $d['jam_keluar'],
                'tanggal_kembali' => $d['tanggal_kembali'],
                'jam_kembali' => $d['jam_kembali'],
                'tujuan' => $d['tujuan'],
                'keperluan' => $d['keperluan'],
                'driver_nama' => $d['driver_nama'],
                'km_berangkat' => $d['km_berangkat'],
                'km_kembali' => $d['km_kembali'],
                'jarak_tempuh' => $jarak,
                'biaya' => $d['biaya'],
                'keterangan' => $d['keterangan'],
                'ketua_nama' => $ketuaNama,
                'manager_nama' => $managerNama,
                'status' => $d['status'],
                'selesai_at' => $d['status'] === 'selesai' ? Carbon::parse($d['tanggal_kembali'].' '.$d['jam_kembali']) : null,
                'created_by' => $bendahara->id,
            ]);

            if ($trip->isSelesai()) {
                $akuntansi->dariBiayaPerjalanan($trip);
            }
        }
    }
}
