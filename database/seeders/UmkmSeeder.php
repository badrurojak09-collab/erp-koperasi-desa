<?php

namespace Database\Seeders;

use App\Models\UmkmGoodsReceipt;
use App\Models\UmkmPartner;
use App\Models\User;
use App\Services\UmkmService;
use Illuminate\Database\Seeder;
use Illuminate\Validation\ValidationException;

/**
 * Seeder demo modul UMKM: 10 UMKM binaan, 22 barang, 6 transaksi barang masuk
 * dengan status bayar lunas, sebagian, dan belum bayar. Deterministik tanpa Faker.
 */
class UmkmSeeder extends Seeder
{
    public function run(): void
    {
        $bendahara = User::where('username', 'bendahara')->first();
        if (! $bendahara) {
            return;
        }

        $daftarMitra = [
            [
                'nama_umkm' => 'Kripik Bu Siti', 'nama_pemilik' => 'Siti Rohmah', 'alamat' => 'Dusun Krajan No. 12',
                'desa' => 'Sukamaju', 'rt' => '001', 'rw' => '002', 'no_hp' => '081234500101',
                'jenis_usaha' => 'Makanan Ringan', 'keterangan' => 'Produksi kripik dan peyek rumahan', 'aktif' => true,
            ],
            [
                'nama_umkm' => 'Kopi Lereng Menoreh', 'nama_pemilik' => 'Agus Setiawan', 'alamat' => 'Dusun Sawahan No. 8',
                'desa' => 'Sukamaju', 'rt' => '002', 'rw' => '003', 'no_hp' => '081234500102',
                'jenis_usaha' => 'Kopi & Minuman', 'keterangan' => 'Kopi robusta dan arabika lereng Menoreh', 'aktif' => true,
            ],
            [
                'nama_umkm' => 'Batik Tulis Sekar Ayu', 'nama_pemilik' => 'Ayu Lestari', 'alamat' => 'Dusun Karanganyar No. 3',
                'desa' => 'Sukamaju', 'rt' => '003', 'rw' => '001', 'no_hp' => '081234500103',
                'jenis_usaha' => 'Kerajinan Batik', 'keterangan' => 'Batik tulis dan busana batik', 'aktif' => true,
            ],
            [
                'nama_umkm' => 'Madu Hutan Kaki Rinjani', 'nama_pemilik' => 'Hendra Gunawan', 'alamat' => 'Dusun Krajan No. 45',
                'desa' => 'Sukamaju', 'rt' => '001', 'rw' => '004', 'no_hp' => '081234500104',
                'jenis_usaha' => 'Madu & Herbal', 'keterangan' => 'Madu hutan dan propolis', 'aktif' => true,
            ],
            [
                'nama_umkm' => 'Anyaman Bambu Pak Slamet', 'nama_pemilik' => 'Slamet Widodo', 'alamat' => 'Dusun Rejosari No. 7',
                'desa' => 'Sukamaju', 'rt' => '004', 'rw' => '002', 'no_hp' => '081234500105',
                'jenis_usaha' => 'Kerajinan Bambu', 'keterangan' => 'Besek, tampah, dan kipas bambu', 'aktif' => true,
            ],
            [
                'nama_umkm' => 'Tempe & Tahu Bu Har', 'nama_pemilik' => 'Sumarni', 'alamat' => 'Dusun Krajan No. 19',
                'desa' => 'Sukamaju', 'rt' => '002', 'rw' => '002', 'no_hp' => '081234500106',
                'jenis_usaha' => 'Olahan Kedelai', 'keterangan' => 'Tempe dan tahu produksi harian', 'aktif' => true,
            ],
            [
                'nama_umkm' => 'Sambal Bu Titik', 'nama_pemilik' => 'Titik Handayani', 'alamat' => 'Dusun Sawahan No. 21',
                'desa' => 'Sukamaju', 'rt' => '002', 'rw' => '003', 'no_hp' => '081234500107',
                'jenis_usaha' => 'Sambal & Bumbu', 'keterangan' => 'Sambal botol dan bumbu pecel', 'aktif' => true,
            ],
            [
                'nama_umkm' => 'Rengginang Mpok Neneng', 'nama_pemilik' => 'Neneng Hasanah', 'alamat' => 'Dusun Rejosari No. 14',
                'desa' => 'Sukamaju', 'rt' => '004', 'rw' => '002', 'no_hp' => '081234500108',
                'jenis_usaha' => 'Makanan Ringan', 'keterangan' => 'Rengginang dan opak', 'aktif' => true,
            ],
            [
                'nama_umkm' => 'Tas Tenun Sekar Arum', 'nama_pemilik' => 'Ratna Dewi', 'alamat' => 'Dusun Karanganyar No. 27',
                'desa' => 'Sukamaju', 'rt' => '003', 'rw' => '001', 'no_hp' => '081234500109',
                'jenis_usaha' => 'Kerajinan Tenun', 'keterangan' => 'Tas dan dompet tenun', 'aktif' => true,
            ],
            [
                'nama_umkm' => 'Kerajinan Tali Kur Mandiri', 'nama_pemilik' => 'Wahyu Prasetyo', 'alamat' => 'Dusun Krajan No. 33',
                'desa' => 'Sukamaju', 'rt' => '001', 'rw' => '002', 'no_hp' => '081234500110',
                'jenis_usaha' => 'Kerajinan Tali Kur', 'keterangan' => 'Belum aktif bermitra kembali', 'aktif' => false,
            ],
        ];

        $mitra = [];
        foreach ($daftarMitra as $m) {
            $mitra[$m['nama_umkm']] = UmkmPartner::firstOrCreate(
                ['nama_umkm' => $m['nama_umkm']],
                array_merge($m, ['created_by' => $bendahara->id]),
            );
        }

        if (UmkmGoodsReceipt::query()->exists()) {
            return;
        }

        $layanan = app(UmkmService::class);
        $tahun = (int) now()->year;
        $tanggal = function (int $hariLalu) use ($tahun): string {
            $t = now()->subDays($hariLalu);
            if ((int) $t->year < $tahun) {
                $t = now()->startOfYear();
            }

            return $t->toDateString();
        };

        $transaksi = [
            [
                'umkm' => 'Kripik Bu Siti', 'hari' => 24, 'bayar_langsung' => 0, 'metode_bayar' => null,
                'catatan' => 'Pasokan kripik dan peyek minggu pertama',
                'items' => [
                    ['Kripik Singkong Balado 250g', 'Makanan Ringan', 'bungkus', 40, 9000, 12000],
                    ['Kripik Pisang Manis 200g', 'Makanan Ringan', 'bungkus', 30, 10000, 13500],
                    ['Keripik Tempe Sagu 200g', 'Makanan Ringan', 'bungkus', 25, 11000, 15000],
                    ['Peyek Kacang 250g', 'Makanan Ringan', 'bungkus', 20, 12000, 16000],
                ],
                'pembayaran' => [['hari' => 20, 'lunas' => true, 'jumlah' => 0, 'metode' => 'tunai', 'catatan' => 'Pelunasan barang masuk']],
            ],
            [
                'umkm' => 'Kopi Lereng Menoreh', 'hari' => 18, 'bayar_langsung' => 500000, 'metode_bayar' => 'transfer',
                'catatan' => 'Titip jual kopi kemasan',
                'items' => [
                    ['Kopi Robusta Bubuk 200g', 'Kopi', 'bungkus', 30, 18000, 24000],
                    ['Kopi Arabika Bubuk 200g', 'Kopi', 'bungkus', 20, 26000, 34000],
                    ['Kopi Jahe Instan 250g', 'Kopi', 'bungkus', 25, 15000, 20000],
                    ['Gula Aren Cair 250ml', 'Bahan Minuman', 'botol', 20, 14000, 18000],
                ],
                'pembayaran' => [['hari' => 12, 'lunas' => false, 'jumlah' => 300000, 'metode' => 'transfer', 'catatan' => 'Angsuran pertama']],
            ],
            [
                'umkm' => 'Batik Tulis Sekar Ayu', 'hari' => 14, 'bayar_langsung' => 0, 'metode_bayar' => null,
                'catatan' => 'Konsinyasi batik tulis dan busana',
                'items' => [
                    ['Kain Batik Tulis 2m', 'Kain Batik', 'kain', 8, 175000, 225000],
                    ['Kemeja Batik Pria', 'Busana Batik', 'pcs', 10, 125000, 175000],
                    ['Blus Batik Wanita', 'Busana Batik', 'pcs', 10, 115000, 165000],
                    ['Selendang Batik', 'Aksesori Batik', 'pcs', 15, 60000, 85000],
                ],
                'pembayaran' => [],
            ],
            [
                'umkm' => 'Madu Hutan Kaki Rinjani', 'hari' => 11, 'bayar_langsung' => 1950000, 'metode_bayar' => 'tunai',
                'catatan' => 'Dibayar lunas saat barang diterima',
                'items' => [
                    ['Madu Hutan 500ml', 'Madu', 'botol', 20, 45000, 60000],
                    ['Madu Hutan 250ml', 'Madu', 'botol', 24, 25000, 35000],
                    ['Propolis Cair 30ml', 'Herbal', 'botol', 15, 30000, 45000],
                ],
                'pembayaran' => [],
            ],
            [
                'umkm' => 'Anyaman Bambu Pak Slamet', 'hari' => 8, 'bayar_langsung' => 200000, 'metode_bayar' => 'tunai',
                'catatan' => 'Anyaman bambu untuk toko unit usaha',
                'items' => [
                    ['Besek Bambu 30x20', 'Kerajinan Bambu', 'pcs', 30, 8000, 11000],
                    ['Tempat Sampah Bambu', 'Kerajinan Bambu', 'pcs', 20, 15000, 22000],
                    ['Kipas Bambu', 'Kerajinan Bambu', 'pcs', 25, 5000, 8000],
                    ['Tampah Bambu', 'Kerajinan Bambu', 'pcs', 15, 12000, 17000],
                ],
                'pembayaran' => [['hari' => 5, 'lunas' => false, 'jumlah' => 300000, 'metode' => 'tunai', 'catatan' => 'Pembayaran sebagian']],
            ],
            [
                'umkm' => 'Tempe & Tahu Bu Har', 'hari' => 5, 'bayar_langsung' => 380000, 'metode_bayar' => 'transfer',
                'catatan' => 'Pasokan tempe dan tahu',
                'items' => [
                    ['Tempe Kedelai Daun', 'Olahan Kedelai', 'pcs', 50, 3000, 4500],
                    ['Tahu Putih Kotak', 'Olahan Kedelai', 'pcs', 60, 2500, 4000],
                    ['Tempe Gembus', 'Olahan Kedelai', 'pcs', 40, 2000, 3000],
                ],
                'pembayaran' => [],
            ],
        ];

        foreach ($transaksi as $t) {
            $umkm = $mitra[$t['umkm']] ?? null;
            if (! $umkm) {
                continue;
            }

            try {
                $items = array_map(fn (array $i) => [
                    'nama_barang' => $i[0], 'kategori' => $i[1], 'satuan' => $i[2],
                    'qty' => $i[3], 'harga_modal' => $i[4], 'harga_jual' => $i[5],
                ], $t['items']);

                $receipt = $layanan->buatBarangMasuk([
                    'umkm_id' => $umkm->id,
                    'tanggal' => $tanggal($t['hari']),
                    'bayar_langsung' => $t['bayar_langsung'],
                    'metode_bayar' => $t['metode_bayar'],
                    'catatan' => $t['catatan'],
                    'items' => $items,
                ], $bendahara->id);

                foreach ($t['pembayaran'] as $p) {
                    $jumlah = $p['lunas'] ? $receipt->fresh()->sisa() : $p['jumlah'];
                    if ($jumlah <= 0) {
                        continue;
                    }
                    $layanan->catatPembayaran($receipt, [
                        'tanggal' => $tanggal($p['hari']),
                        'jumlah' => $jumlah,
                        'metode' => $p['metode'],
                        'catatan' => $p['catatan'],
                    ], $bendahara->id);
                }
            } catch (ValidationException $e) {
                continue;
            }
        }
    }
}
