<?php

/*
|--------------------------------------------------------------------------
| Modul Administrasi & Persuratan
|--------------------------------------------------------------------------
| Nilai awal jenis surat dan template siap pakai. Nilai jenis surat,
| template, format nomor, dan ketentuan lain dapat diubah lewat
| Pengaturan > Persuratan dan menu Jenis Surat.
*/

return [

    'jenis' => [
        ['kode' => 'undangan', 'nama' => 'Undangan', 'kode_klasifikasi' => '005'],
        ['kode' => 'pemberitahuan', 'nama' => 'Pemberitahuan', 'kode_klasifikasi' => '006'],
        ['kode' => 'surat_tugas', 'nama' => 'Surat Tugas', 'kode_klasifikasi' => '041'],
        ['kode' => 'surat_keterangan', 'nama' => 'Surat Keterangan', 'kode_klasifikasi' => '145'],
        ['kode' => 'surat_pengantar', 'nama' => 'Surat Pengantar', 'kode_klasifikasi' => '090'],
        ['kode' => 'edaran', 'nama' => 'Edaran', 'kode_klasifikasi' => '007'],
        ['kode' => 'lainnya', 'nama' => 'Lainnya', 'kode_klasifikasi' => '000'],
    ],

    'template' => [
        [
            'kode' => 'undangan_rapat',
            'nama' => 'Undangan Rapat',
            'jenis_kode' => 'undangan',
            'perihal' => 'Undangan Rapat Pengurus dan Anggota',
            'isi' => '<p>Dengan hormat,</p><p>Sehubungan dengan kegiatan koperasi {nama_koperasi}, kami mengundang Bapak/Ibu untuk menghadiri rapat yang akan dilaksanakan pada:</p><ul><li>Hari/Tanggal: ................................</li><li>Waktu: ................................</li><li>Tempat: ................................</li><li>Acara: ................................</li></ul><p>Demikian undangan ini kami sampaikan. Atas perhatian dan kehadiran Bapak/Ibu, kami ucapkan terima kasih.</p>',
        ],
        [
            'kode' => 'surat_tugas',
            'nama' => 'Surat Tugas',
            'jenis_kode' => 'surat_tugas',
            'perihal' => 'Surat Tugas Pelaksanaan Kegiatan',
            'isi' => '<p>Ketua {nama_koperasi} dengan ini menugaskan kepada:</p><ul><li>Nama: ................................</li><li>Jabatan: ................................</li></ul><p>Untuk melaksanakan tugas ................................ pada tanggal ................................ di ................................</p><p>Surat tugas ini diberikan untuk dilaksanakan dengan penuh tanggung jawab dan dilaporkan hasilnya kepada pengurus koperasi.</p>',
        ],
        [
            'kode' => 'surat_keterangan',
            'nama' => 'Surat Keterangan Anggota',
            'jenis_kode' => 'surat_keterangan',
            'perihal' => 'Surat Keterangan Anggota Aktif',
            'isi' => '<p>Yang bertanda tangan di bawah ini menerangkan bahwa:</p><ul><li>Nama: ................................</li><li>Nomor Anggota: ................................</li><li>Alamat: ................................</li></ul><p>Adalah benar anggota aktif {nama_koperasi}. Surat keterangan ini dibuat untuk keperluan ................................</p>',
        ],
        [
            'kode' => 'surat_pengantar',
            'nama' => 'Surat Pengantar',
            'jenis_kode' => 'surat_pengantar',
            'perihal' => 'Surat Pengantar',
            'isi' => '<p>Dengan hormat,</p><p>Kami menerangkan bahwa Bapak/Ibu ................................ beralamat di ................................ adalah anggota {nama_koperasi}.</p><p>Surat pengantar ini kami sampaikan untuk keperluan ................................ di instansi yang Bapak/Ibu tuju.</p><p>Demikian surat pengantar ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.</p>',
        ],
    ],

    'format_nomor_surat' => '{nomor}/{kode}/{romawi}/{tahun}',
    'format_agenda_masuk' => 'AG-{nomor}/{romawi}/{tahun}',
    'surat_kaki' => 'Dokumen ini diterbitkan secara elektronik oleh koperasi dan sah tanpa tanda tangan basah.',
];
