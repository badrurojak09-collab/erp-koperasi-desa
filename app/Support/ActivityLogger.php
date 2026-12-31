<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    /**
     * Label modul log aktivitas.
     *
     * @return array<string, string>
     */
    public static function daftarModul(): array
    {
        return [
            'auth' => 'Akun & Masuk',
            'anggota' => 'Keanggotaan',
            'simpanan' => 'Simpanan',
            'pinjaman' => 'Pinjaman',
            'unit_usaha' => 'Unit Usaha',
            'umkm' => 'UMKM',
            'aset' => 'Manajemen Aset',
            'persuratan' => 'Persuratan',
            'penggajian' => 'Penggajian',
            'akuntansi' => 'Kas & Akuntansi',
            'kas_bank' => 'Buku Kas & Bank',
            'inventaris' => 'Inventaris Kantor',
            'pengaturan' => 'Pengaturan',
            'pengguna' => 'Pengguna',
            'peran' => 'Peran & Hak Akses',
            'backup' => 'Backup Database',
            'laporan' => 'Laporan & RAT',
            'log' => 'Log Aktivitas',
            'wa' => 'Notifikasi WhatsApp',
            'umum' => 'Umum',
        ];
    }

    /**
     * Tentukan modul dari kode aksi.
     */
    public static function modulUntuk(string $aksi): string
    {
        $peta = [
            'login' => 'auth', 'logout' => 'auth', 'gagal_login' => 'auth', 'ganti_sandi' => 'auth', 'reset_sandi' => 'auth',
            'tambah_anggota' => 'anggota', 'ubah_anggota' => 'anggota', 'hapus_anggota' => 'anggota',
            'impor_anggota' => 'anggota', 'ekspor_anggota' => 'anggota',
            'tutup_keanggotaan' => 'anggota', 'aktifkan_kembali' => 'anggota',
            'ubah_wa' => 'pengaturan', 'buat_pengingat_wa' => 'wa', 'tandai_wa_terkirim' => 'wa',
            'catat_pencairan' => 'pinjaman', 'tambah_agunan' => 'pinjaman', 'alihkan_agunan' => 'pinjaman',
            'kembalikan_agunan' => 'pinjaman', 'ajukan_restrukturisasi' => 'pinjaman',
            'setujui_restrukturisasi' => 'pinjaman', 'tolak_restrukturisasi' => 'pinjaman',
            'penutupan_simpanan' => 'simpanan',
            'ubah_pengaturan' => 'pengaturan', 'ubah_pengaturan_backup' => 'pengaturan',
            'ubah_email' => 'pengaturan', 'tes_email' => 'pengaturan',
            'tambah_pengguna' => 'pengguna', 'ubah_pengguna' => 'pengguna', 'hapus_pengguna' => 'pengguna',
            'reset_sandi_pengguna' => 'pengguna', 'ubah_peran_pengguna' => 'pengguna',
            'tambah_peran' => 'peran', 'ubah_peran' => 'peran', 'hapus_peran' => 'peran',
            'salin_peran' => 'peran', 'ubah_matriks_izin' => 'peran',
            'ubah_pengaturan_pengguna' => 'pengguna', 'bersihkan_log' => 'log',
            'backup' => 'backup', 'hapus_backup' => 'backup',
            'ekspor_log' => 'log',
            'siapkan_rat' => 'laporan',
            'perjalanan_kendaraan' => 'aset', 'selesai_perjalanan' => 'aset',
            'tambah_transfer_kas' => 'kas_bank', 'ubah_akun_kas_bank' => 'kas_bank',
            'tambah_rekonsiliasi' => 'kas_bank', 'ubah_rekonsiliasi' => 'kas_bank',
            'selesai_rekonsiliasi' => 'kas_bank', 'ubah_pengaturan_kas_bank' => 'kas_bank',
            'tambah_barang_kantor' => 'inventaris', 'ubah_barang_kantor' => 'inventaris', 'hapus_barang_kantor' => 'inventaris',
            'tambah_penerimaan_barang' => 'inventaris', 'ajukan_permintaan_barang' => 'inventaris',
            'setujui_permintaan_barang' => 'inventaris', 'tolak_permintaan_barang' => 'inventaris',
            'serahkan_permintaan_barang' => 'inventaris', 'tambah_pengeluaran_barang' => 'inventaris',
            'koreksi_stok_barang' => 'inventaris', 'ekspor_laporan_inventaris' => 'inventaris',
            'ubah_pengaturan_inventaris' => 'inventaris',
            'tambah_surat_keluar' => 'persuratan', 'ubah_surat_keluar' => 'persuratan', 'hapus_surat_keluar' => 'persuratan',
            'tandatangani_surat' => 'persuratan', 'kirim_surat' => 'persuratan', 'arsipkan_surat' => 'persuratan',
            'tambah_surat_masuk' => 'persuratan', 'ubah_surat_masuk' => 'persuratan', 'hapus_surat_masuk' => 'persuratan',
            'disposisi_surat' => 'persuratan', 'ubah_disposisi_surat' => 'persuratan', 'hapus_disposisi_surat' => 'persuratan',
            'retensi_arsip' => 'persuratan', 'ekspor_arsip_surat' => 'persuratan',
            'ubah_pengaturan_persuratan' => 'persuratan',
            'tambah_jenis_surat' => 'persuratan', 'ubah_jenis_surat' => 'persuratan', 'hapus_jenis_surat' => 'persuratan',
            'tambah_pegawai' => 'penggajian', 'ubah_pegawai' => 'penggajian', 'hapus_pegawai' => 'penggajian',
            'ubah_gaji_pegawai' => 'penggajian',
            'tambah_komponen_gaji' => 'penggajian', 'ubah_komponen_gaji' => 'penggajian', 'hapus_komponen_gaji' => 'penggajian',
            'buat_periode_gaji' => 'penggajian', 'hitung_gaji' => 'penggajian', 'ubah_item_gaji' => 'penggajian',
            'finalisasi_gaji' => 'penggajian', 'bayar_gaji' => 'penggajian', 'bayar_gaji_massal' => 'penggajian',
            'hapus_periode_gaji' => 'penggajian', 'ekspor_rekap_gaji' => 'penggajian', 'ubah_pengaturan_penggajian' => 'penggajian',
            'tambah_kategori_aset' => 'aset', 'ubah_kategori_aset' => 'aset',
            'tambah_aset' => 'aset', 'ubah_aset' => 'aset',
            'tambah_unit_usaha' => 'unit_usaha', 'ubah_unit_usaha' => 'unit_usaha',
            'tambah_produk' => 'unit_usaha', 'ubah_produk' => 'unit_usaha',
            'penjualan_unit_usaha' => 'unit_usaha', 'void_penjualan' => 'unit_usaha',
            'pembelian_unit_usaha' => 'unit_usaha', 'penyesuaian_stok' => 'unit_usaha',
            'setoran_unit_usaha' => 'unit_usaha',
        ];

        if (isset($peta[$aksi])) {
            return $peta[$aksi];
        }

        $aturan = [
            'backup' => 'backup',
            'log' => 'log',
            'email' => 'pengaturan',
            'pengaturan' => 'pengaturan',
            'pengguna' => 'pengguna',
            'peran' => 'peran',
            'matriks' => 'peran',
            'anggota' => 'anggota',
            'umkm' => 'umkm',
            'perjalanan' => 'aset',
            'aset' => 'aset',
            'penyusutan' => 'aset',
            'mutasi' => 'aset',
            'disposal' => 'aset',
            'perbaikan' => 'aset',
            'pindah' => 'aset',
            'kategori' => 'aset',
            'simpanan' => 'simpanan',
            'sandi' => 'auth',
            'login' => 'auth',
            'pinjaman' => 'pinjaman',
            'angsuran' => 'pinjaman',
            'unit' => 'unit_usaha',
            'produk' => 'unit_usaha',
            'penjualan' => 'unit_usaha',
            'pembelian' => 'unit_usaha',
            'stok' => 'unit_usaha',
            'setoran' => 'unit_usaha',
            'jurnal' => 'akuntansi',
            'kas' => 'akuntansi',
            'tutup_buku' => 'akuntansi',
            'saldo_awal' => 'akuntansi',
            'akun' => 'akuntansi',
            'shu' => 'akuntansi',
            'rat' => 'laporan',
            'surat' => 'persuratan',
            'disposisi' => 'persuratan',
            'retensi' => 'persuratan',
            'jenis_surat' => 'persuratan',
            'persuratan' => 'persuratan',
            'transfer_kas' => 'kas_bank',
            'transfer' => 'kas_bank',
            'rekonsiliasi' => 'kas_bank',
            'inventaris' => 'inventaris',
            'permintaan_barang' => 'inventaris',
            'barang_kantor' => 'inventaris',
        ];

        foreach ($aturan as $kata => $modul) {
            if (str_contains($aksi, $kata)) {
                return $modul;
            }
        }

        return 'umum';
    }

    public static function catat(string $aksi, string $deskripsi, ?Model $subjek = null, ?int $userId = null, ?string $modul = null): ActivityLog
    {
        return ActivityLog::create([
            'user_id' => $userId ?? auth()->id(),
            'aksi' => $aksi,
            'modul' => $modul ?? static::modulUntuk($aksi),
            'deskripsi' => mb_substr($deskripsi, 0, 255),
            'subject_type' => $subjek ? $subjek->getMorphClass() : null,
            'subject_id' => $subjek?->getKey(),
        ]);
    }
}
