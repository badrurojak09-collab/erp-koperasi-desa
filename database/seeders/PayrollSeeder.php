<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\EmployeeComponent;
use App\Models\PayrollPeriod;
use App\Models\SalaryComponent;
use App\Models\SalaryHistory;
use App\Models\User;
use App\Services\PayrollService;
use App\Support\Pengaturan;
use Illuminate\Database\Seeder;

/**
 * Data demo penggajian: 10 pegawai lintas jabatan, 3 periode (dibayar, final,
 * draf), tunjangan, potongan, honor rapat, dan lembur. Deterministik tanpa Faker.
 */
class PayrollSeeder extends Seeder
{
    public function run(): void
    {
        SalaryComponent::pastikanDefault();
        $master = SalaryComponent::query()->pluck('id', 'kode');

        $bendahara = User::where('username', 'bendahara')->first();
        $ketua = User::where('username', 'ketua')->first();
        $kasir = User::where('username', 'kasir')->first();
        $pengurus = User::where('username', 'pengurus')->first();

        $daftar = [
            [
                'nama' => 'H. Slamet Riyadi', 'user_id' => $ketua?->id, 'nip' => '196803121990031001',
                'jabatan' => 'ketua', 'unit' => 'Pengurus', 'tanggal_masuk' => '2024-03-12', 'no_hp' => '081234500001',
                'npwp' => '09.123.456.7-501.000', 'bank_nama' => 'Bank Jateng', 'bank_rekening' => '1230000101',
                'gaji_pokok' => 3500000,
                'komponen' => [
                    'tunjangan_jabatan' => 750000, 'tunjangan_transport' => 250000, 'tunjangan_komunikasi' => 200000,
                    'honor_rapat' => 300000, 'bpjs_kesehatan' => 100000, 'potongan_koperasi' => 50000,
                ],
            ],
            [
                'nama' => 'Siti Aminah', 'user_id' => $bendahara?->id, 'nip' => '198407202010012002',
                'jabatan' => 'bendahara', 'unit' => 'Pengurus', 'tanggal_masuk' => '2024-03-12', 'no_hp' => '081234500002',
                'npwp' => '08.234.567.8-501.000', 'bank_nama' => 'Bank Jateng', 'bank_rekening' => '1230000102',
                'gaji_pokok' => 3000000,
                'komponen' => [
                    'tunjangan_jabatan' => 500000, 'tunjangan_transport' => 200000, 'tunjangan_komunikasi' => 150000,
                    'honor_rapat' => 250000, 'bpjs_kesehatan' => 100000, 'pajak_penghasilan' => 50000, 'potongan_koperasi' => 50000,
                ],
            ],
            [
                'nama' => 'Budi Santoso', 'user_id' => $pengurus?->id, 'nip' => '198605102012011003',
                'jabatan' => 'manager', 'unit' => 'Kantor Pusat', 'tanggal_masuk' => '2024-04-01', 'no_hp' => '081234500003',
                'npwp' => '07.345.678.9-501.000', 'bank_nama' => 'BRI', 'bank_rekening' => '1230000103',
                'gaji_pokok' => 2800000,
                'komponen' => [
                    'tunjangan_jabatan' => 400000, 'tunjangan_transport' => 200000, 'tunjangan_komunikasi' => 150000,
                    'honor_rapat' => 200000, 'bpjs_kesehatan' => 100000, 'potongan_koperasi' => 50000,
                ],
            ],
            [
                'nama' => 'Dewi Lestari', 'user_id' => $kasir?->id, 'nip' => '199208142015032004',
                'jabatan' => 'kasir', 'unit' => 'Kantor Pusat', 'tanggal_masuk' => '2024-05-02', 'no_hp' => '081234500004',
                'npwp' => null, 'bank_nama' => 'Bank Jateng', 'bank_rekening' => '1230000104',
                'gaji_pokok' => 2200000,
                'komponen' => [
                    'tunjangan_jabatan' => 250000, 'tunjangan_transport' => 150000, 'tunjangan_komunikasi' => 100000,
                    'honor_rapat' => 150000, 'bpjs_kesehatan' => 100000, 'potongan_koperasi' => 50000,
                ],
            ],
            [
                'nama' => 'Rina Kusumawati', 'user_id' => null, 'nip' => '199409232017012005',
                'jabatan' => 'kasir', 'unit' => 'Unit Usaha Toko', 'tanggal_masuk' => '2024-06-03', 'no_hp' => '081234500005',
                'npwp' => null, 'bank_nama' => null, 'bank_rekening' => null,
                'gaji_pokok' => 2000000,
                'komponen' => [
                    'tunjangan_transport' => 100000, 'honor_rapat' => 100000, 'bpjs_kesehatan' => 50000,
                ],
            ],
            [
                'nama' => 'Agus Prasetyo', 'user_id' => null, 'nip' => '199011052015011006',
                'jabatan' => 'karyawan', 'unit' => 'Unit Simpan Pinjam', 'tanggal_masuk' => '2024-07-01', 'no_hp' => '081234500006',
                'npwp' => null, 'bank_nama' => 'BRI', 'bank_rekening' => '1230000106',
                'gaji_pokok' => 1900000,
                'komponen' => [
                    'tunjangan_transport' => 150000, 'lembur' => 200000, 'bpjs_kesehatan' => 100000, 'potongan_koperasi' => 25000,
                ],
            ],
            [
                'nama' => 'Lina Marlina', 'user_id' => null, 'nip' => '199305172016012007',
                'jabatan' => 'karyawan', 'unit' => 'Kantor Pusat', 'tanggal_masuk' => '2024-08-01', 'no_hp' => '081234500007',
                'npwp' => null, 'bank_nama' => 'Bank Jateng', 'bank_rekening' => '1230000107',
                'gaji_pokok' => 1850000,
                'komponen' => [
                    'tunjangan_transport' => 150000, 'bpjs_kesehatan' => 100000, 'potongan_koperasi' => 25000,
                ],
            ],
            [
                'nama' => 'Joko Susilo', 'user_id' => null, 'nip' => '198812222014011008',
                'jabatan' => 'karyawan', 'unit' => 'Unit Usaha Toko', 'tanggal_masuk' => '2024-09-02', 'no_hp' => '081234500008',
                'npwp' => null, 'bank_nama' => null, 'bank_rekening' => null,
                'gaji_pokok' => 1800000,
                'komponen' => [
                    'tunjangan_transport' => 150000, 'honor_rapat' => 100000, 'bpjs_kesehatan' => 100000, 'potongan_koperasi' => 25000,
                ],
            ],
            [
                'nama' => 'Andi Firmansyah', 'user_id' => null, 'nip' => '199506302018011009',
                'jabatan' => 'petugas_unit_usaha', 'unit' => 'Unit Usaha Toko', 'tanggal_masuk' => '2024-10-01', 'no_hp' => '081234500009',
                'npwp' => null, 'bank_nama' => null, 'bank_rekening' => null,
                'gaji_pokok' => 1750000,
                'komponen' => [
                    'tunjangan_transport' => 100000, 'lembur' => 150000, 'bpjs_kesehatan' => 50000,
                ],
            ],
            [
                'nama' => 'Nur Aini', 'user_id' => null, 'nip' => '199702142019012010',
                'jabatan' => 'petugas_unit_usaha', 'unit' => 'Unit Usaha Sembako', 'tanggal_masuk' => '2024-11-01', 'no_hp' => '081234500010',
                'npwp' => null, 'bank_nama' => null, 'bank_rekening' => null,
                'gaji_pokok' => 1750000,
                'komponen' => [
                    'tunjangan_transport' => 100000, 'lembur' => 150000, 'bpjs_kesehatan' => 50000,
                ],
            ],
        ];

        $pegawaiByNama = [];
        foreach ($daftar as $row) {
            $komponen = $row['komponen'];
            unset($row['komponen']);
            $row['status'] = 'aktif';
            $row['tanggal_keluar'] = null;

            $pegawai = Employee::query()->where('nama', $row['nama'])->first();
            if (! $pegawai) {
                $pegawai = Employee::create($row);
                SalaryHistory::create([
                    'employee_id' => $pegawai->id,
                    'tanggal' => '2024-12-31',
                    'gaji_pokok_lama' => 0,
                    'gaji_pokok_baru' => $pegawai->gaji_pokok,
                    'komponen_lama' => [],
                    'komponen_baru' => [],
                    'keterangan' => 'Gaji awal dari seeder demo',
                    'created_by' => $bendahara?->id,
                ]);
            }
            $pegawaiByNama[$pegawai->nama] = $pegawai;

            if ($pegawai->components()->count() === 0) {
                foreach ($komponen as $kode => $nominal) {
                    $masterId = $master[$kode] ?? null;
                    $masterRow = $masterId ? SalaryComponent::find($masterId) : null;
                    if (! $masterRow) {
                        continue;
                    }
                    EmployeeComponent::create([
                        'employee_id' => $pegawai->id,
                        'salary_component_id' => $masterRow->id,
                        'nama' => $masterRow->nama,
                        'jenis' => $masterRow->jenis,
                        'nominal' => $nominal,
                        'aktif' => true,
                    ]);
                }
            }
        }

        $service = app(PayrollService::class);
        $tahun = (int) (Pengaturan::get('tahun_buku') ?: now()->year);
        $bulanIni = (int) now()->month;
        $daftarBulan = $bulanIni >= 3 ? [$bulanIni - 2, $bulanIni - 1, $bulanIni] : [1, 2, 3];
        $userId = $bendahara?->id ?? $ketua?->id;

        foreach ($daftarBulan as $index => $bulan) {
            $periode = PayrollPeriod::firstOrCreate(
                ['bulan' => $bulan, 'tahun' => $tahun],
                ['status' => 'draf', 'catatan' => 'Gaji bulanan pegawai dan honor pengurus', 'created_by' => $userId],
            );

            if ($periode->status === 'draf' && $periode->items()->count() === 0) {
                $service->hitung($periode, $userId);
            }

            if ($index === 0) {
                if ($periode->isDraf()) {
                    $service->finalisasi($periode->fresh(), $userId);
                }
                if ($periode->fresh()->isFinal()) {
                    $service->bayarMassal($periode->fresh(), [
                        'tanggal' => $periode->tanggalAkhir()->toDateString(),
                        'metode' => 'transfer',
                        'catatan' => 'Transfer payroll bank',
                    ], $userId);
                }
            } elseif ($index === 1) {
                if ($periode->isDraf()) {
                    $service->finalisasi($periode->fresh(), $userId);
                }
            }
        }
    }
}
