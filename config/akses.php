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
                'savings.view', 'loans.view', 'accounting.view', 'business.view',
                'reports.view',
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
                'savings.view', 'savings.manage',
                'loans.view', 'loans.manage',
                'accounting.view', 'accounting.manage',
                'business.view',
                'reports.view',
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
                'loans.view',
                'reports.view',
            ],
        ],
        'pengurus' => [
            'label' => 'Pengurus (Operator)',
            'deskripsi' => 'Operator pendataan anggota dan administrasi harian.',
            'izin' => [
                'dashboard.view',
                'members.view', 'members.create', 'members.update', 'members.import', 'members.export',
                'savings.view', 'loans.view', 'business.view',
                'reports.view',
            ],
        ],
        'pengawas' => [
            'label' => 'Pengawas',
            'deskripsi' => 'Hanya dapat melihat dasbor dan laporan (baca saja).',
            'izin' => [
                'dashboard.view',
                'members.view', 'members.export',
                'savings.view', 'loans.view', 'accounting.view', 'business.view',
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
        'savings.manage' => 'Mengelola transaksi simpanan',
        'loans.view' => 'Melihat pinjaman',
        'loans.manage' => 'Mengelola pinjaman',
        'accounting.view' => 'Melihat kas dan akuntansi',
        'accounting.manage' => 'Mengelola kas dan akuntansi',
        'business.view' => 'Melihat unit usaha',
        'business.manage' => 'Mengelola unit usaha',
        'reports.view' => 'Melihat laporan',
        'settings.view' => 'Melihat pengaturan',
        'settings.manage' => 'Mengubah pengaturan',
        'users.view' => 'Melihat pengguna',
        'users.manage' => 'Mengelola pengguna',
    ],

    'modul' => [
        'simpanan' => [
            'judul' => 'Simpanan',
            'ikon' => 'savings',
            'izin' => 'savings.view',
            'deskripsi' => 'Simpanan pokok, simpanan wajib, simpanan sukarela, dan penarikan.',
            'rencana' => [
                'Pencatatan setoran dan penarikan simpanan per anggota',
                'Buku simpanan anggota dan rekap saldo',
                'Cetak bukti transaksi',
            ],
        ],
        'pinjaman' => [
            'judul' => 'Pinjaman',
            'ikon' => 'loans',
            'izin' => 'loans.view',
            'deskripsi' => 'Pengajuan, persetujuan, pencairan, angsuran, dan denda pinjaman.',
            'rencana' => [
                'Pengajuan dan persetujuan pinjaman',
                'Jadwal angsuran dan perhitungan bunga',
                'Pembayaran angsuran, denda keterlambatan, dan kartu pinjaman',
            ],
        ],
        'kas-akuntansi' => [
            'judul' => 'Kas & Akuntansi',
            'ikon' => 'accounting',
            'izin' => 'accounting.view',
            'deskripsi' => 'Kas harian, kas bank, buku besar, dan laporan keuangan.',
            'rencana' => [
                'Buku kas harian dan kas bank',
                'Jurnal umum dan buku besar',
                'Neraca saldo, laporan laba rugi, dan neraca',
            ],
        ],
        'unit-usaha' => [
            'judul' => 'Unit Usaha',
            'ikon' => 'business',
            'izin' => 'business.view',
            'deskripsi' => 'Penjualan unit usaha koperasi seperti sembako, simpan pinjam, dan jasa lainnya.',
            'rencana' => [
                'Kasir penjualan unit usaha',
                'Stok barang dan harga',
                'Setoran hasil unit usaha ke kas koperasi',
            ],
        ],
        'laporan' => [
            'judul' => 'Laporan',
            'ikon' => 'reports',
            'izin' => 'reports.view',
            'deskripsi' => 'Kumpulan laporan koperasi untuk pengurus, pengawas, dan rapat anggota.',
            'rencana' => [
                'Laporan anggota dan simpanan',
                'Laporan pinjaman dan tunggakan',
                'Laporan keuangan dan SHU',
            ],
        ],
    ],

];
