<?php

namespace Database\Seeders;

use App\Models\OfficeItem;
use App\Models\User;
use App\Services\OfficeInventoryService;
use Illuminate\Database\Seeder;

/**
 * Seeder inventaris kantor: 12 barang lintas kategori (beberapa di bawah minimum),
 * 4 penerimaan, 5 permintaan dengan variasi status, 2 pengeluaran langsung,
 * dan 1 koreksi stok. Deterministik tanpa Faker dan aman dijalankan berulang.
 */
class OfficeInventorySeeder extends Seeder
{
    public function run(): void
    {
        if (OfficeItem::query()->exists()) {
            return;
        }

        $layanan = app(OfficeInventoryService::class);
        $bendahara = User::where('username', 'bendahara')->first() ?? User::where('role', 'bendahara')->first() ?? User::first();
        $ketua = User::where('username', 'ketua')->first() ?? User::where('role', 'ketua')->first() ?? $bendahara;
        $kasir = User::where('username', 'kasir')->first() ?? User::where('role', 'kasir')->first() ?? $bendahara;
        $pengurus = User::where('username', 'pengurus')->first() ?? User::where('role', 'pengurus')->first() ?? $bendahara;
        if (! $bendahara) {
            return;
        }

        $daftarBarang = [
            ['nama' => 'Kertas HVS A4 70 gram', 'kategori' => 'atk', 'satuan' => 'rim', 'stok' => 18, 'stok_minimum' => 5, 'lokasi' => 'Lemari ATK ruang kantor', 'keterangan' => 'Kertas untuk surat menyurat dan laporan'],
            ['nama' => 'Pulpen Ballpoint Hitam', 'kategori' => 'atk', 'satuan' => 'buah', 'stok' => 30, 'stok_minimum' => 10, 'lokasi' => 'Lemari ATK ruang kantor', 'keterangan' => null],
            ['nama' => 'Spidol Whiteboard', 'kategori' => 'atk', 'satuan' => 'buah', 'stok' => 6, 'stok_minimum' => 8, 'lokasi' => 'Meja sekretariat', 'keterangan' => 'Sering habis untuk rapat pengurus'],
            ['nama' => 'Amplop Surat Putih', 'kategori' => 'atk', 'satuan' => 'kotak', 'stok' => 4, 'stok_minimum' => 2, 'lokasi' => 'Lemari ATK ruang kantor', 'keterangan' => null],
            ['nama' => 'Map Plastik F4', 'kategori' => 'perlengkapan', 'satuan' => 'buah', 'stok' => 25, 'stok_minimum' => 5, 'lokasi' => 'Rak arsip kantor', 'keterangan' => null],
            ['nama' => 'Alat Kebersihan Kantor', 'kategori' => 'perlengkapan', 'satuan' => 'set', 'stok' => 2, 'stok_minimum' => 3, 'lokasi' => 'Gudang belakang', 'keterangan' => 'Sapu, pengki, dan pel lantai'],
            ['nama' => 'Lakban Bening', 'kategori' => 'perlengkapan', 'satuan' => 'roll', 'stok' => 10, 'stok_minimum' => 3, 'lokasi' => 'Gudang belakang', 'keterangan' => null],
            ['nama' => 'Baterai AA', 'kategori' => 'elektronik', 'satuan' => 'pak', 'stok' => 12, 'stok_minimum' => 4, 'lokasi' => 'Lemari elektronik', 'keterangan' => 'Untuk mikrofon dan remot rapat'],
            ['nama' => 'Kabel HDMI 1,5 Meter', 'kategori' => 'elektronik', 'satuan' => 'buah', 'stok' => 1, 'stok_minimum' => 2, 'lokasi' => 'Lemari elektronik', 'keterangan' => 'Kabel proyektor rapat'],
            ['nama' => 'Lampu LED 12 Watt', 'kategori' => 'elektronik', 'satuan' => 'buah', 'stok' => 8, 'stok_minimum' => 3, 'lokasi' => 'Gudang belakang', 'keterangan' => null],
            ['nama' => 'Air Minum Galon', 'kategori' => 'lainnya', 'satuan' => 'galon', 'stok' => 15, 'stok_minimum' => 5, 'lokasi' => 'Dapur kantor', 'keterangan' => 'Kebutuhan harian kantor'],
            ['nama' => 'Gas LPG 3 Kg', 'kategori' => 'lainnya', 'satuan' => 'tabung', 'stok' => 3, 'stok_minimum' => 4, 'lokasi' => 'Dapur kantor', 'keterangan' => null],
        ];

        $items = [];
        foreach ($daftarBarang as $row) {
            $row['tanggal'] = '2026-01-02';
            $item = $layanan->buatBarang($row);
            $items[$item->nama] = $item;
        }

        // 4 penerimaan barang.
        $penerimaan = [
            ['tanggal' => '2026-01-10', 'item' => 'Kertas HVS A4 70 gram', 'jumlah' => 10, 'harga_satuan' => 55000, 'pemasok' => 'Toko ATK Sumber Rejeki', 'nomor_dokumen' => 'INV-2026-001', 'keterangan' => 'Pembelian awal tahun'],
            ['tanggal' => '2026-02-05', 'item' => 'Pulpen Ballpoint Hitam', 'jumlah' => 20, 'harga_satuan' => 3500, 'pemasok' => 'Toko ATK Sumber Rejeki', 'nomor_dokumen' => 'INV-2026-014', 'keterangan' => 'Stok untuk pelayanan anggota'],
            ['tanggal' => '2026-03-12', 'item' => 'Baterai AA', 'jumlah' => 6, 'harga_satuan' => 18000, 'pemasok' => 'Toko Elektronik Maju', 'nomor_dokumen' => 'INV-2026-027', 'keterangan' => 'Persiapan rapat anggota'],
            ['tanggal' => '2026-04-08', 'item' => 'Air Minum Galon', 'jumlah' => 10, 'harga_satuan' => 20000, 'pemasok' => 'Depot Air Tirta', 'nomor_dokumen' => 'NOTA-0408', 'keterangan' => 'Kebutuhan dapur kantor'],
        ];
        foreach ($penerimaan as $row) {
            $item = $items[$row['item']];
            unset($row['item']);
            $row['item_id'] = $item->id;
            $layanan->terimaBarang($row, $bendahara->id);
        }

        // 5 permintaan dengan variasi status.
        $ajukan = function (string $tanggal, string $unit, string $namaItem, float $jumlah, string $keperluan, User $pemohon) use ($layanan, $items) {
            return $layanan->ajukanPermintaan([
                'tanggal' => $tanggal,
                'unit' => $unit,
                'item_id' => $items[$namaItem]->id,
                'jumlah' => $jumlah,
                'keperluan' => $keperluan,
            ], $pemohon->id);
        };

        // 1) Diajukan
        $ajukan('2026-06-22', 'Kantor Pusat', 'Kertas HVS A4 70 gram', 1, 'Cetak laporan bulanan dan undangan rapat', $pengurus);

        // 2) Disetujui (belum diserahkan)
        $req = $ajukan('2026-06-18', 'Unit Simpan Pinjam', 'Pulpen Ballpoint Hitam', 5, 'Kebutuhan pencatatan transaksi anggota', $kasir);
        $layanan->setujuiPermintaan($req, $ketua->id);

        // 3) Ditolak dengan alasan
        $req = $ajukan('2026-05-14', 'Unit Usaha Toko', 'Spidol Whiteboard', 10, 'Melengkapi papan pengumuman toko', $pengurus);
        $layanan->tolakPermintaan($req, 'Stok sedang menipis dan permintaan melebihi kebutuhan wajar. Ajukan kembali setelah pembelian bulan depan.', $bendahara->id);

        // 4) Diserahkan
        $req = $ajukan('2026-06-05', 'Kantor Pusat', 'Map Plastik F4', 5, 'Pengarsipan berkas anggota baru', $kasir);
        $req = $layanan->setujuiPermintaan($req, $bendahara->id);
        $layanan->serahkanPermintaan($req, 'Rina Kusumawati', $bendahara->id);

        // 5) Diserahkan
        $req = $ajukan('2026-06-11', 'Unit Usaha Sembako', 'Baterai AA', 2, 'Mikrofon dan remot untuk kegiatan toko', $pengurus);
        $req = $layanan->setujuiPermintaan($req, $ketua->id);
        $layanan->serahkanPermintaan($req, 'Joko Susilo', $bendahara->id);

        // 2 pengeluaran barang langsung.
        $layanan->keluarkanBarangLangsung([
            'tanggal' => '2026-05-11',
            'item_id' => $items['Spidol Whiteboard']->id,
            'jumlah' => 2,
            'penerima' => 'Budi Santoso',
            'keperluan' => 'Keperluan mendadak rapat koordinasi dengan mitra',
            'keterangan' => 'Rapat koordinasi mendadak',
        ], $bendahara->id);

        $layanan->keluarkanBarangLangsung([
            'tanggal' => '2026-05-20',
            'item_id' => $items['Kertas HVS A4 70 gram']->id,
            'jumlah' => 1,
            'penerima' => 'Rina Kusumawati',
            'keperluan' => 'Cetak surat undangan rapat anggota mendesak',
            'keterangan' => null,
        ], $bendahara->id);

        // 1 koreksi stok (stock opname).
        $layanan->koreksiStok([
            'tanggal' => '2026-06-30',
            'item_id' => $items['Map Plastik F4']->id,
            'stok_fisik' => 19,
            'alasan' => 'Hasil stock opname: 1 map rusak/sobek saat pemakaian sehingga tidak layak pakai.',
        ], $bendahara->id);

        // Pastikan ada permintaan berstatus diajukan tersisa untuk demo persetujuan.
        unset($ajukan, $req, $pembelian, $penerimaan, $items);
    }
}
