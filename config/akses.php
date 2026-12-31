<?php

/*
|--------------------------------------------------------------------------
| Peran (Role) dan Hak Akses
|--------------------------------------------------------------------------
| Satu-satunya sumber kebenaran untuk peran pengguna dan izinnya.
| Tambah izin baru di "izin", lalu petakan ke peran di "roles".
| Peran super_admin otomatis memiliki semua izin (wildcard "*").
*/

return [

    'roles' => [
        'super_admin' => [
            'label' => 'Super Admin',
            'deskripsi' => 'Pengelola penuh sistem, pengguna, dan pengaturan.',
            'izin' => ['*'],
        ],
        'ketua' => [
            'label' => 'Ketua',
            'deskripsi' => 'Pimpinan koperasi. Melihat seluruh data, mengelola pengaturan, dan mengawasi laporan.',
            'izin' => [
                'dashboard.view',
                'members.view', 'members.export',
                'savings.view', 'savings.approve',
                'loans.view', 'loans.approve', 'loans.restructure.approve',
                'wa.view', 'wa.manage',
                'accounting.view', 'accounting.shu_finalize',
                'business.view', 'assets.view', 'assets.trips.view',
                'umkm.report',
                'reports.view', 'reports.manage',
                'settings.view', 'settings.manage',
                'users.view',
            ],
        ],
        'bendahara' => [
            'label' => 'Bendahara',
            'deskripsi' => 'Mengelola keuangan: simpanan, pinjaman, kas, akuntansi, dan pengaturan tarif.',
            'izin' => [
                'dashboard.view',
                'members.view', 'members.export',
                'savings.view', 'savings.manage', 'savings.correct', 'savings.close',
                'loans.view', 'loans.manage', 'loans.review', 'loans.correct',
                'loans.disburse', 'loans.collateral', 'loans.restructure',
                'wa.view', 'wa.manage',
                'accounting.view', 'accounting.manage', 'accounting.cash', 'accounting.journal',
                'business.view', 'business.manage', 'business.void', 'assets.view', 'assets.manage', 'assets.trips.view', 'assets.trips.manage',
                'umkm.view', 'umkm.manage', 'umkm.receipt', 'umkm.report',
                'reports.view', 'reports.manage',
                'settings.view', 'settings.manage',
            ],
        ],
        'kasir' => [
            'label' => 'Kasir',
            'deskripsi' => 'Melayani transaksi harian dan membantu pendataan anggota.',
            'izin' => [
                'dashboard.view',
                'members.view', 'members.create', 'members.update', 'members.import', 'members.export',
                'savings.view', 'savings.manage',
                'loans.view', 'loans.manage',
                'wa.view', 'wa.manage',
                'accounting.view', 'accounting.cash',
                'business.view', 'business.manage',
                'assets.trips.view', 'assets.trips.manage',
                'umkm.view', 'umkm.receipt',
                'reports.view',
            ],
        ],
        'pengurus' => [
            'label' => 'Pengurus (Operator)',
            'deskripsi' => 'Operator pendataan anggota dan administrasi harian.',
            'izin' => [
                'dashboard.view',
                'members.view', 'members.create', 'members.update', 'members.import', 'members.export',
                'savings.view', 'savings.manage',
                'loans.view', 'loans.manage',
                'wa.view',
                'business.view', 'business.manage',
                'assets.trips.view', 'assets.trips.manage',
                'umkm.view', 'umkm.receipt',
                'reports.view',
            ],
        ],
        'pengawas' => [
            'label' => 'Pengawas',
            'deskripsi' => 'Hanya dapat melihat dasbor dan laporan (baca saja).',
            'izin' => [
                'dashboard.view',
                'members.view', 'members.export',
                'savings.view', 'loans.view', 'accounting.view', 'business.view', 'assets.view', 'assets.trips.view',
                'wa.view',
                'umkm.report',
                'reports.view',
                'settings.view',
            ],
        ],
    ],

    'izin' => [
        'dashboard.view' => 'Melihat dasbor',
        'members.view' => 'Melihat data anggota',
        'members.create' => 'Menambah anggota',
        'members.update' => 'Mengubah data anggota',
        'members.delete' => 'Menghapus anggota',
        'members.import' => 'Mengimpor data anggota',
        'members.export' => 'Mengekspor data anggota',
        'savings.view' => 'Melihat simpanan',
        'savings.manage' => 'Mencatat transaksi simpanan dan simpanan wajib massal',
        'savings.correct' => 'Mengajukan koreksi atau pembatalan transaksi simpanan',
        'savings.approve' => 'Menyetujui koreksi atau pembatalan transaksi simpanan',
        'loans.view' => 'Melihat pinjaman, jadwal angsuran, dan kartu pinjaman',
        'loans.manage' => 'Mengajukan pinjaman dan mencatat pembayaran angsuran',
        'loans.review' => 'Memeriksa pengajuan pinjaman',
        'loans.approve' => 'Menyetujui atau menolak pengajuan pinjaman',
        'loans.correct' => 'Membatalkan atau mengoreksi pembayaran pinjaman',
        'loans.disburse' => 'Mencatat pencairan pinjaman penuh atau bertahap',
        'loans.collateral' => 'Mengelola agunan, mengalihkan agunan, dan mencatat pengembalian agunan',
        'loans.restructure' => 'Mengajukan restrukturisasi pinjaman aktif',
        'loans.restructure.approve' => 'Menyetujui atau menolak restrukturisasi pinjaman',
        'savings.close' => 'Menutup keanggotaan (anggota keluar) dan mengaktifkan kembali anggota',
        'wa.view' => 'Melihat antrean dan riwayat notifikasi WhatsApp',
        'wa.manage' => 'Membuat pengingat WhatsApp dan menandai pesan terkirim',
        'accounting.view' => 'Melihat kas, akuntansi, dan laporan keuangan',
        'accounting.manage' => 'Mengelola kas dan akuntansi',
        'accounting.cash' => 'Mencatat kas masuk dan kas keluar harian',
        'accounting.journal' => 'Mengelola bagan akun, jurnal umum manual, tutup buku, dan saldo awal',
        'accounting.shu_finalize' => 'Memfinalisasi pembagian SHU tahunan',
        'business.view' => 'Melihat unit usaha',
        'business.manage' => 'Mengelola unit usaha, penjualan, pembelian, stok, dan setoran',
        'business.void' => 'Membatalkan (void) penjualan unit usaha',
        'assets.view' => 'Melihat manajemen aset',
        'assets.manage' => 'Mengelola aset, penyusutan, mutasi, dan disposal',
        'assets.trips.view' => 'Melihat riwayat perjalanan kendaraan dan mencetak surat jalan',
        'assets.trips.manage' => 'Mencatat perjalanan kendaraan dan melengkapi perjalanan yang masih di jalan',
        'umkm.view' => 'Melihat data UMKM binaan, barang UMKM, barang masuk, dan pembayaran',
        'umkm.manage' => 'Mengelola master UMKM, harga jual barang, stok opname, dan pembayaran ke pemasok UMKM',
        'umkm.receipt' => 'Mencatat barang masuk dari pemasok UMKM',
        'umkm.report' => 'Melihat dan mencetak laporan UMKM',
        'reports.view' => 'Melihat laporan dan RAT',
        'reports.manage' => 'Menyiapkan administrasi RAT tahun buku',
        'settings.view' => 'Melihat pengaturan',
        'settings.manage' => 'Mengubah pengaturan',
        'settings.email' => 'Mengatur email/SMTP dan mengirim email uji coba (khusus super admin)',
        'backup.manage' => 'Mengelola backup database: pengaturan, membuat, mengunduh, dan menghapus (khusus super admin)',
        'logs.view' => 'Melihat dan mengekspor log aktivitas (khusus super admin)',
        'users.view' => 'Melihat pengguna',
        'users.manage' => 'Mengelola pengguna',
    ],

    // Semua modul sudah punya halaman nyata; tidak ada lagi halaman placeholder.
    'modul' => [],

];
