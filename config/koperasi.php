<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Dasar Aplikasi Koperasi
|--------------------------------------------------------------------------
| Nilai default pengaturan, pilihan tema dan warna aksen, serta pengelompokan
| menu Pengaturan. Nilai yang disimpan di tabel settings menimpa default ini.
*/

return [

    'default' => [
        // Profil koperasi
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
        'logo_path' => '',
        'kop_surat_path' => '',
        'qris_path' => '',

        // Periode / tahun buku
        'tahun_buku' => '2026',
        'periode_mulai' => '2026-01-01',
        'periode_selesai' => '2026-12-31',

        // Tarif dan ketentuan
        'simpanan_pokok' => '100000',
        'simpanan_wajib' => '20000',
        'bunga_pinjaman_default' => '12',
        'denda_keterlambatan_tipe' => 'persen',
        'denda_keterlambatan_persen' => '1',
        'denda_keterlambatan_nominal' => '2000',

        // Pembagian SHU (persen, total harus 100)
        'shu_jasa_anggota' => '20',
        'shu_jasa_modal' => '20',
        'shu_cadangan' => '30',
        'shu_pengurus' => '10',
        'shu_pegawai' => '5',
        'shu_pembangunan' => '5',
        'shu_sosial' => '10',

        // Persuratan
        'format_nomor_surat' => '{nomor}/{kode}/{romawi}/{tahun}',
        'format_agenda_masuk' => 'AG-{nomor}/{romawi}/{tahun}',
        'surat_penandatangan_id' => '',
        'surat_penandatangan_jabatan' => 'Ketua Koperasi',
        'surat_penandatangan_nip' => '',
        'surat_kaki' => 'Dokumen ini diterbitkan secara elektronik oleh koperasi dan sah tanpa tanda tangan basah.',

        // Penggajian
        'gaji_pokok_default' => '1500000',
        'gaji_tunjangan_jabatan_default' => '300000',
        'gaji_tunjangan_transport_default' => '150000',
        'gaji_tunjangan_komunikasi_default' => '100000',
        'gaji_potongan_bpjs_default' => '100000',
        'gaji_potongan_koperasi_default' => '50000',
        'gaji_judul_slip' => 'SLIP GAJI PEGAWAI',
        'gaji_judul_rekap' => 'REKAP GAJI PEGAWAI',
        'gaji_bendahara_nama' => '',
        'gaji_ketua_nama' => '',

        // Buku kas & bank
        'kas_akun_kas_default' => '1-1101',
        'kas_akun_bank_default' => '1-1102',
        'kas_format_nomor_transfer' => 'TRF-{tahun}{bulan}-{urut}',
        'kas_judul_buku' => 'BUKU KAS / BANK',
        'kas_judul_transfer' => 'BUKTI TRANSFER ANTAR KAS / BANK',
        'kas_judul_rekonsiliasi' => 'LEMBAR REKONSILIASI BANK',
        'kas_judul_arus_kas' => 'LAPORAN ARUS KAS',
        'kas_bendahara_nama' => '',
        'kas_ketua_nama' => '',

        // Inventaris & permintaan barang kantor (ATK)
        'inventaris_prefix_barang' => 'BRG-',
        'inventaris_prefix_permintaan' => 'PRM-',
        'inventaris_prefix_penerimaan' => 'TRM-',
        'inventaris_prefix_pengeluaran' => 'KLR-',
        'inventaris_prefix_koreksi' => 'ADJ-',
        'inventaris_penyetuju' => 'bendahara,ketua',
        'inventaris_judul_permintaan' => 'BUKTI PERMINTAAN BARANG',
        'inventaris_judul_terima' => 'BUKTI TERIMA BARANG',
        'inventaris_judul_pengeluaran' => 'BUKTI PENGELUARAN BARANG',
        'inventaris_judul_laporan_stok' => 'LAPORAN STOK BARANG KANTOR',
        'inventaris_judul_laporan_mutasi' => 'LAPORAN MUTASI BARANG KANTOR',
        'inventaris_bendahara_nama' => '',
        'inventaris_ketua_nama' => '',

        // Manajemen pengguna dan peran
        'users_password_min' => '8',
        'users_session_idle_minutes' => '30',
        'users_force_password_change' => '0',
        'users_protected_permissions' => 'users.manage,roles.manage,logs.view,logs.delete',

        // Tampilan
        'tema' => 'krem',
        'warna_aksen' => 'hutan',

        // Email / SMTP untuk reset kata sandi dan email uji coba
        'smtp_host' => '',
        'smtp_port' => '587',
        'smtp_username' => '',
        'smtp_password' => '',
        'smtp_enkripsi' => 'tls',
        'smtp_pengirim_alamat' => '',
        'smtp_pengirim_nama' => '',

        // Backup database otomatis
        'backup_aktif' => '1',
        'backup_jadwal' => 'harian',
        'backup_jumlah_simpan' => '7',

        // Notifikasi WhatsApp (hanya membuka wa.me, tanpa pengiriman otomatis)
        'wa_nomor_koperasi' => '081234567890',
        'wa_aktif_simpanan_masuk' => '1',
        'wa_aktif_penarikan' => '1',
        'wa_aktif_angsuran_jatuh_tempo' => '1',
        'wa_aktif_angsuran_diterima' => '1',
        'wa_aktif_pinjaman_disetujui' => '1',
        'wa_aktif_penutupan_simpanan' => '1',
        'wa_template_simpanan_masuk' => 'Yth. {nama} ({nomor}),\nSetoran simpanan Anda sebesar {jumlah} pada {tanggal} telah kami catat. Saldo simpanan Anda saat ini {sisa}. Terima kasih.\n— {nama_koperasi}',
        'wa_template_penarikan' => 'Yth. {nama} ({nomor}),\nPenarikan simpanan sebesar {jumlah} pada {tanggal} telah kami proses. Saldo simpanan Anda saat ini {sisa}.\n— {nama_koperasi}',
        'wa_template_angsuran_jatuh_tempo' => 'Yth. {nama} ({nomor}),\nPengingat: angsuran pinjaman Anda sebesar {jumlah} jatuh tempo pada {tanggal}. Sisa kewajiban Anda {sisa}. Mohon segera lakukan pembayaran.\n— {nama_koperasi}',
        'wa_template_angsuran_diterima' => 'Yth. {nama} ({nomor}),\nPembayaran angsuran sebesar {jumlah} pada {tanggal} telah kami terima. Sisa pokok pinjaman Anda {sisa}. Terima kasih.\n— {nama_koperasi}',
        'wa_template_pinjaman_disetujui' => 'Yth. {nama} ({nomor}),\nPengajuan pinjaman Anda sebesar {jumlah} telah disetujui pada {tanggal}. Silakan hubungi pengurus untuk proses pencairan. Sisa yang belum dicairkan {sisa}.\n— {nama_koperasi}',
        'wa_template_penutupan_simpanan' => 'Yth. {nama} ({nomor}),\nKeanggotaan Anda telah ditutup pada {tanggal}. Total simpanan yang dikembalikan sebesar {jumlah}. Sisa simpanan Anda {sisa}. Terima kasih telah menjadi anggota.\n— {nama_koperasi}',
    ],

    // Pengelompokan kolom di halaman Pengaturan
    'grup' => [
        'profil' => [
            'judul' => 'Profil Koperasi',
            'kolom' => [
                'nama_koperasi', 'alamat', 'desa', 'kecamatan', 'kabupaten', 'provinsi', 'kode_pos',
                'telepon', 'email', 'badan_hukum_nama', 'badan_hukum_nomor', 'tanggal_berdiri',
                'ketua_nama', 'bendahara_nama', 'sekretaris_nama',
            ],
        ],
        'periode' => [
            'judul' => 'Periode & Tahun Buku',
            'kolom' => ['tahun_buku', 'periode_mulai', 'periode_selesai'],
        ],
        'tarif' => [
            'judul' => 'Tarif & Ketentuan Simpan Pinjam',
            'kolom' => ['simpanan_pokok', 'simpanan_wajib', 'bunga_pinjaman_default', 'denda_keterlambatan_tipe', 'denda_keterlambatan_persen', 'denda_keterlambatan_nominal'],
        ],
        'shu' => [
            'judul' => 'Pembagian SHU Tahunan',
            'kolom' => ['shu_jasa_anggota', 'shu_jasa_modal', 'shu_cadangan', 'shu_pengurus', 'shu_pegawai', 'shu_pembangunan', 'shu_sosial'],
        ],
        'dokumen' => [
            'judul' => 'Logo, Kop Surat & QRIS',
            'kolom' => ['logo_path', 'kop_surat_path', 'qris_path'],
        ],
        'tampilan' => [
            'judul' => 'Tema & Warna Aksen',
            'kolom' => ['tema', 'warna_aksen'],
        ],
        'email' => [
            'judul' => 'Email / SMTP',
            'kolom' => ['smtp_host', 'smtp_port', 'smtp_username', 'smtp_password', 'smtp_enkripsi', 'smtp_pengirim_alamat', 'smtp_pengirim_nama'],
        ],
        'backup' => [
            'judul' => 'Backup Database',
            'kolom' => ['backup_aktif', 'backup_jadwal', 'backup_jumlah_simpan'],
        ],
        'pengguna' => [
            'judul' => 'Manajemen Pengguna',
            'kolom' => ['users_password_min', 'users_session_idle_minutes', 'users_force_password_change', 'users_protected_permissions'],
        ],
        'kas_bank' => [
            'judul' => 'Buku Kas & Bank',
            'kolom' => ['kas_akun_kas_default', 'kas_akun_bank_default', 'kas_format_nomor_transfer', 'kas_judul_buku', 'kas_judul_transfer', 'kas_judul_rekonsiliasi', 'kas_judul_arus_kas', 'kas_bendahara_nama', 'kas_ketua_nama'],
        ],
        'inventaris' => [
            'judul' => 'Inventaris & Permintaan Barang Kantor',
            'kolom' => ['inventaris_prefix_barang', 'inventaris_prefix_permintaan', 'inventaris_prefix_penerimaan', 'inventaris_prefix_pengeluaran', 'inventaris_prefix_koreksi', 'inventaris_penyetuju', 'inventaris_judul_permintaan', 'inventaris_judul_terima', 'inventaris_judul_pengeluaran', 'inventaris_judul_laporan_stok', 'inventaris_judul_laporan_mutasi', 'inventaris_bendahara_nama', 'inventaris_ketua_nama'],
        ],
    ],

    // Tema permukaan (latar, kartu, teks)
    'tema' => [
        'krem' => [
            'label' => 'Krem Ivory (default)',
            'deskripsi' => 'Hangat, elegan, dan nyaman dibaca.',
            'warna' => [
                '--bg' => '#f6f1e4',
                '--surface' => '#fffdf7',
                '--surface-2' => '#f0e8d6',
                '--ink' => '#22302a',
                '--muted' => '#6d756c',
                '--line' => '#e3d9c3',
                '--shadow' => '0 1px 2px rgba(45, 58, 48, .06), 0 8px 24px rgba(45, 58, 48, .06)',
            ],
        ],
        'terang' => [
            'label' => 'Terang Bersih',
            'deskripsi' => 'Latar putih dengan garis tipis.',
            'warna' => [
                '--bg' => '#f4f6f5',
                '--surface' => '#ffffff',
                '--surface-2' => '#eef2f0',
                '--ink' => '#1c2a24',
                '--muted' => '#66736c',
                '--line' => '#dde5e0',
                '--shadow' => '0 1px 2px rgba(28, 42, 36, .05), 0 8px 24px rgba(28, 42, 36, .05)',
            ],
        ],
        'gelap' => [
            'label' => 'Gelap',
            'deskripsi' => 'Nyaman digunakan di malam hari.',
            'warna' => [
                '--bg' => '#121a17',
                '--surface' => '#1a2520',
                '--surface-2' => '#223029',
                '--ink' => '#e8efe9',
                '--muted' => '#9fb0a5',
                '--line' => '#2c3d34',
                '--shadow' => '0 1px 2px rgba(0, 0, 0, .3), 0 8px 24px rgba(0, 0, 0, .25)',
            ],
        ],
    ],

    // Warna aksen
    'aksen' => [
        'hutan' => [
            'label' => 'Hijau Hutan',
            'primary' => '#1f5d43',
            'dark' => '#143d2c',
            'soft' => '#e2efe7',
            'ring' => 'rgba(31, 93, 67, .22)',
            'sidebar' => '#143a2b',
            'sidebar-2' => '#1b4a37',
        ],
        'zamrud' => [
            'label' => 'Hijau Zamrud',
            'primary' => '#0f766e',
            'dark' => '#0b4f4a',
            'soft' => '#dcf3f0',
            'ring' => 'rgba(15, 118, 110, .22)',
            'sidebar' => '#0b3f3b',
            'sidebar-2' => '#10504b',
        ],
        'laut' => [
            'label' => 'Biru Laut',
            'primary' => '#1d4f8f',
            'dark' => '#14386a',
            'soft' => '#e0ebf7',
            'ring' => 'rgba(29, 79, 143, .22)',
            'sidebar' => '#12315c',
            'sidebar-2' => '#1a437c',
        ],
        'kopi' => [
            'label' => 'Cokelat Kopi',
            'primary' => '#7a4a2b',
            'dark' => '#56331c',
            'soft' => '#f3e7dc',
            'ring' => 'rgba(122, 74, 43, .22)',
            'sidebar' => '#3f2717',
            'sidebar-2' => '#573622',
        ],
        'marun' => [
            'label' => 'Merah Marun',
            'primary' => '#8a2c3b',
            'dark' => '#611e29',
            'soft' => '#f6e2e5',
            'ring' => 'rgba(138, 44, 59, .22)',
            'sidebar' => '#4c1821',
            'sidebar-2' => '#69232f',
        ],
        'ungu' => [
            'label' => 'Ungu Tua',
            'primary' => '#5b3f8c',
            'dark' => '#402b66',
            'soft' => '#ece6f6',
            'ring' => 'rgba(91, 63, 140, .22)',
            'sidebar' => '#2f204d',
            'sidebar-2' => '#453074',
        ],
    ],

];
