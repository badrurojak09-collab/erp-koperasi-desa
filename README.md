# ERP Koperasi Desa

Aplikasi web untuk **Koperasi Desa/Kelurahan** dan unit simpan pinjamnya. Dibangun dengan Laravel 13, PHP 8.3+ (siap untuk PHP 8.5 dan MySQL di cPanel), tampilan Blade + CSS murni (tanpa CDN, tanpa framework CSS berat), responsif untuk HP dan desktop, serta seluruh antarmuka berbahasa Indonesia.

Ini adalah **potongan pertama sampai keenam**: fondasi aplikasi (login, peran, pengaturan, master anggota, impor/ekspor, dasbor), **modul Simpanan**, **modul Pinjaman**, **Kas & Akuntansi + SHU**, **Unit Usaha**, **Laporan & RAT**, **Manajemen Aset**, **Modul UMKM**, **Riwayat Perjalanan Kendaraan dan Surat Jalan**, serta **penyelesaian modul**: HPP otomatis penjualan, jurnal biaya perjalanan, integrasi stok UMKM ke Unit Usaha, backup database otomatis, log aktivitas lengkap, dan reset kata sandi lewat email/SMTP. Semua menu modul sudah punya halaman nyata (tidak ada placeholder).

## Fitur Potongan 1

- **Autentikasi**: masuk dengan email atau nama pengguna + kata sandi, akun aktif/nonaktif, pembatasan percobaan masuk, ganti kata sandi sendiri, keluar dengan aman.
- **Manajemen pengguna dan peran**: `super_admin`, `ketua`, `bendahara`, `kasir`, `pengurus` (operator), `pengawas` (hanya lihat laporan). Daftar peran dan hak akses ada di satu tempat: [`config/akses.php`](config/akses.php).
- **Pengaturan koperasi**: nama, alamat, desa/kecamatan/kabupaten/provinsi, badan hukum (nama & nomor), tanggal berdiri, ketua/bendahara/sekretaris, logo, kop surat, QRIS statis, periode/tahun buku, tarif simpanan pokok, simpanan wajib per bulan, bunga pinjaman default, denda keterlambatan, tema (Krem Ivory default, Terang, Gelap), dan 6 pilihan warna aksen (Hijau Hutan default, Zamrud, Biru Laut, Cokelat Kopi, Merah Marun, Ungu Tua).
- **Master anggota**: nomor anggota otomatis format `ANG-2026-0001` (urut per tahun, mengikuti tahun tanggal masuk), data pribadi lengkap (NIK 16 digit, nama, tempat/tanggal lahir, jenis kelamin, alamat, RT/RW, desa, kecamatan, pekerjaan, no HP), tanggal masuk, status aktif/nonaktif/keluar, foto opsional, catatan, pencarian, dan filter (status, desa, jenis kelamin).
- **Impor/ekspor anggota**: XLSX dan CSV **tanpa package tambahan** (memakai ekstensi PHP `zip` dan `dom` yang tersedia di cPanel). Tersedia unduh template XLSX/CSV, hasil impor berisi ringkasan dan alasan baris yang dilewati, ekspor mengikuti filter aktif.
- **Dasbor**: jumlah anggota (aktif dan baru bulan ini), total simpanan, pinjaman berjalan beserta sisa pokok, total pinjaman disalurkan, grafik batang 6 bulan terakhir (SVG/CSS murni, tanpa library chart), aktivitas terbaru, anggota terbaru, dan ringkasan periode aktif.
- **Seeder demo bebas Faker**: data koperasi desa yang wajar (6 pengguna untuk setiap peran, 48 anggota, simpanan pokok/wajib/sukarela/penarikan, pinjaman, aktivitas, pengaturan). Package `fakerphp/faker` tidak ada di `composer.json`.
- **Menu modul siap isi**: pada potongan 1 menu modul berikutnya masih berupa placeholder; sejak potongan 4 semuanya sudah menjadi halaman nyata.
- **Pengujian**: 151 test fitur (auth, akses peran, CRUD & nomor anggota, pengaturan, impor/ekspor, manajemen pengguna, dasbor, seeder, Simpanan, Pinjaman, Kas & Akuntansi + SHU, Unit Usaha, Laporan & RAT, Manajemen Aset, UMKM, Riwayat Perjalanan Kendaraan, HPP penjualan, integrasi UMKM, backup, log aktivitas, dan reset kata sandi).

## Fitur Potongan 2: Modul Simpanan

- **Jenis simpanan**: Simpanan Pokok (dibayar sekali saat menjadi anggota), Simpanan Wajib (bulanan), dan Simpanan Sukarela (bebas). Nominal pokok dan wajib diambil dari **Pengaturan** dan bisa diubah kapan saja.
- **Pencatatan transaksi**: setoran tunai dan penarikan dengan tanggal, keterangan, dan petugas yang mencatat. Nomor transaksi otomatis format `SIM-2026-000001` (urut per tahun tanggal transaksi). Penarikan hanya mengurangi saldo Simpanan Sukarela dan **ditolak bila melebihi saldo**; simpanan pokok dan wajib tidak dapat ditarik selama menjadi anggota. Simpanan pokok hanya bisa dicatat sekali per anggota.
- **Buku simpanan per anggota**: kartu saldo Simpanan Pokok, Wajib, Sukarela, dan Total; riwayat transaksi dengan filter tanggal dan jenis; kolom **saldo sukarela berjalan** setelah tiap transaksi sukarela/penarikan. Bisa dibuka dari menu **Simpanan → pilih anggota**, atau dari tombol **Buku Simpanan** di profil anggota.
- **Daftar transaksi simpanan**: filter tanggal mulai/selesai, jenis, anggota (nama/nomor), dan pencarian nomor transaksi/keterangan; ringkasan total setoran, total penarikan, selisih bersih, dan jumlah transaksi sah sesuai filter; total saldo simpanan seluruh anggota.
- **Bukti transaksi cetak**: halaman cetak rapi dengan kop koperasi dari Pengaturan (memakai gambar kop surat bila diunggah, atau nama/alamat/kontak/badan hukum koperasi), jumlah dan terbilang, saldo setelah transaksi, kolom tanda tangan petugas dan anggota. Tombol **Cetak / Simpan PDF** memakai cetak browser (tanpa package PDF). Transaksi yang dibatalkan/dikoreksi ditandai jelas.
- **Simpanan wajib massal**: catat simpanan wajib untuk semua anggota aktif atau anggota tertentu, 1–12 bulan sekaligus, dengan konfirmasi dan hasil ringkas (berhasil, total nominal, dilewati/gagal beserta alasannya). Bulan yang sudah tercatat otomatis dilewati sehingga tidak dobel.
- **Koreksi dan pembatalan**: hanya **bendahara** dan **super_admin** yang dapat mengajukan pembatalan atau koreksi data (jumlah, tanggal, keterangan) dengan alasan wajib. Pengajuan berlaku setelah **disetujui ketua** (atau super_admin) dan bisa ditolak dengan catatan. Transaksi asli **tidak dihapus**: statusnya menjadi *Dibatalkan* atau *Dikoreksi* (diganti transaksi baru dengan nomor baru), tidak dihitung ke saldo, dan tercatat di log aktivitas (`ajukan_koreksi`, `setujui_koreksi`, `tolak_koreksi`). Koreksi/pembatalan yang membuat saldo sukarela negatif ditolak.
- **Dasbor**: total simpanan, simpanan bersih bulan ini, dan grafik 6 bulan memakai data transaksi simpanan nyata berstatus *sah* (transaksi dibatalkan/dikoreksi tidak dihitung).
- **Seeder demo**: semua 48 anggota memiliki simpanan pokok, simpanan wajib beberapa bulan, sebagian memiliki simpanan sukarela dan penarikan; semua dengan nomor transaksi dan data siap dasbor.

## Fitur Potongan 3: Modul Pinjaman

- **Pengajuan pinjaman**: dipilih oleh **kasir, bendahara, pengurus, atau super_admin** (pilih anggota aktif, jumlah pinjaman, tenor 1–120 bulan, jenis bunga flat atau efektif-menurun, bunga % per tahun dengan default dari Pengaturan, tujuan, agunan teks dan/atau berkas PDF/JPG/PNG maks 2 MB, tanggal pengajuan, catatan). Nomor pinjaman otomatis format `PIN-2026-0001`.
- **Persetujuan berjenjang**: *Diajukan* → **diperiksa bendahara** → **disetujui atau ditolak ketua** dengan alasan. Super admin boleh melewati pemeriksaan. Saat disetujui, **jadwal angsuran dibuat otomatis** sesuai jenis bunga dan tanggal mulai; pokok, total bunga, total bayar, dan sisa pinjaman tersimpan. Semua langkah tercatat di log aktivitas (`ajukan_pinjaman`, `periksa_pinjaman`, `setujui_pinjaman`, `tolak_pinjaman`).
- **Simulasi angsuran**: halaman `/pinjaman/simulasi` menghitung angsuran per bulan, total bunga, total bayar, dan rincian jadwal **tanpa menyimpan data**. Bunga flat: bunga tetap dari pokok awal. Bunga efektif: bunga menurun mengikuti sisa pokok dengan angsuran total tetap.
- **Jadwal angsuran & kartu pinjaman**: jadwal menampilkan angsuran ke, jatuh tempo, pokok, bunga, total, sudah dibayar, denda, dan status (belum bayar / lunas / terlambat). **Kartu pinjaman** dicetak dengan kop koperasi (cetak browser ke PDF) lengkap dengan rincian jadwal.
- **Pembayaran angsuran**: penuh atau sebagian, dengan tanggal bayar, keterangan, dan petugas. Nomor kwitansi otomatis format `BYR-2026-000001`. Alokasi: denda tertunggak dulu (angsuran terlama), lalu bunga, lalu pokok. **Denda keterlambatan otomatis** dari Pengaturan: tipe *persen* (`angsuran × persen/100 × hari/30`, persen per bulan) atau *nominal* per hari (`nominal × hari`), dihitung sejak hari lewat jatuh tempo, bisa dilunasi atau dicicil, dan dibekukan saat angsuran lunas. **Pelunasan dipercepat** = sisa pokok + bunga berjalan (maks 30 hari) + denda, menandai semua angsuran lunas dan status pinjaman *Lunas*. **Lebih bayar ditolak** (baik angsuran maupun pelunasan). Riwayat pembayaran tampil di detail pinjaman dan **kwitansi bisa dicetak** dengan kop koperasi.
- **Daftar pinjaman & daftar angsuran/tunggakan**: filter tanggal, status (diajukan, diperiksa, disetujui, berjalan, lunas, ditolak, macet), anggota, dan pencarian; ringkasan total pinjaman berjalan, total tunggakan, total denda, angsuran jatuh tempo bulan ini, jumlah angsuran terlambat, dan pengajuan menunggu.
- **Koreksi/pembatalan pembayaran**: hanya **bendahara** dan **super_admin**, dengan alasan wajib. Pembayaran menjadi berstatus *Dibatalkan* (riwayat **tidak dihapus**), alokasi angsuran dikembalikan, sisa pokok dan status pinjaman dihitung ulang, tercatat di log aktivitas (`batalkan_pembayaran`).
- **Dasbor**: total pinjaman disalurkan memakai data pinjaman nyata (berjalan + lunas, tanpa pengajuan/ditolak), tunggakan, pengajuan menunggu, grafik pinjaman dicairkan, dan ikon aktivitas pinjaman.
- **Seeder demo**: 8 pinjaman beberapa anggota dengan status berbeda (berjalan normal, berjalan menunggak, bunga efektif, lunas, sebagian dibayar, diajukan, diperiksa, ditolak) beserta jadwal, pembayaran, dan kwitansi bernomor otomatis.

## Fitur Potongan 4: Kas & Akuntansi, SHU, Unit Usaha, Laporan & RAT, Manajemen Aset

- **Bagan akun (COA)**: 31 akun standar koperasi (aset, kewajiban, ekuitas, pendapatan, beban, termasuk akun **Harga Pokok Penjualan** `5-1201`) yang dapat ditambah dan diubah (kode, nama, jenis, saldo normal, tanda akun kas/bank, status aktif). Akun yang sudah dipakai jurnal tidak dapat dihapus.
- **Jurnal otomatis**: setiap setoran/penarikan simpanan (pokok, wajib, sukarela), pencairan pinjaman, pembayaran angsuran (pokok, bunga, denda), penjualan & pembelian unit usaha, setoran kas unit usaha, perolehan/penyusutan/perbaikan/disposal aset, serta koreksi/pembatalan transaksi membuat jurnal seimbang dengan nomor `JRN-2026-000001` (urut per tahun). Bila akun standar belum ada (misalnya test lama tanpa seeder), jurnal otomatis dilewati tanpa menggagalkan transaksi.
- **Jurnal umum manual**: multi-baris oleh bendahara/super_admin, wajib debit = kredit, tercatat di log aktivitas. Jurnal tidak dihapus; koreksi memakai **jurnal balik** (debit/kredit ditukar, tertaut ke jurnal asal, alasan wajib).
- **Buku kas harian**: filter akun kas/bank, rentang tanggal, pencarian, saldo awal & berjalan, total masuk/keluar, input kas masuk/keluar oleh kasir/bendahara, cetak berkop.
- **Laporan keuangan**: Buku Besar, Neraca Saldo, Laba Rugi, Neraca, dan Perubahan Ekuitas dengan filter periode/akun, deteksi keseimbangan, dan cetak berkop (cetak browser ke PDF).
- **Tutup buku & saldo awal**: bendahara mengunci periode tahun buku; jurnal penutup memindahkan pendapatan/beban ke SHU Tahun Berjalan, transaksi baru di periode terkunci ditolak. Saldo awal akun neraca dicatat sekali, selisih otomatis ke Modal Awal.
- **SHU tahunan**: persentase 7 pos diatur di Pengaturan (total wajib 100%); SHU dihitung dari laba rugi tahun buku, jasa anggota dari partisipasi transaksi (setoran simpanan + pembayaran pinjaman), jasa modal dari saldo simpanan akhir tahun; rincian per anggota, filter, cetak berkop, draf oleh bendahara, dan **finalisasi oleh ketua** (setelah final tidak dapat dihitung ulang).
- **Dasbor**: kartu kas, bank, laba/rugi bulan ini, dan SHU berjalan; ikon aktivitas modul baru.
- **Unit Usaha**: unit toko/sembako/jasa, produk & harga, penjualan kasir (potong stok, tolak stok kurang dan bayar kurang, kembalian, nomor `JUAL-2026-000001`), struk thermal teks polos 32 karakter, nota A4 berkop, void oleh bendahara (stok kembali + jurnal balik), pembelian (tambah stok + jurnal Persediaan/Kas, nomor `PBL-2026-0001`), penyesuaian stok, dan setoran kas unit usaha ke bank (`STU-2026-0001`).
- **Laporan & RAT**: laporan anggota, simpanan, pinjaman, tunggakan (semua dengan cetak berkop), serta administrasi RAT per tahun buku (jadwal, tempat, status, catatan) dan laporan pertanggungjawaban RAT berkop berisi ringkasan keanggotaan, laba rugi, dan pembagian SHU.
- **Manajemen Aset**: kategori aset (umur ekonomis, metode garis lurus atau saldo menurun), aset tetap dengan nomor `AST-2026-0001` dan jurnal perolehan, penyusutan per periode yang **idempoten** (menjalankan ulang periode sama tidak membuat penyusutan/jurnal ganda; beban dibatasi sampai nilai sisa), mutasi perbaikan/pindah lokasi/disposal dengan jurnalnya, serta laporan aset berkop memakai layout cetak.
- **Seeder demo bebas Faker**: COA + saldo awal 2022 + jurnal kas 2025/2026, tutup buku 2025, SHU 2025 final oleh ketua, 2 unit usaha dengan produk/penjualan/void/pembelian/setoran, 5 aset dengan penyusutan 3 periode, perbaikan, dan disposal. Semua jurnal seimbang dan neraca seimbang.

## Fitur Potongan 5: Modul UMKM dan Riwayat Perjalanan Kendaraan

### A. Modul UMKM (menu baru "UMKM")

- **Master UMKM / pemasok**: nama UMKM, nama pemilik, alamat, desa, RT/RW, nomor HP, jenis usaha, keterangan, dan status aktif. Tambah, ubah, nonaktifkan/aktifkan, pencarian (nama UMKM, pemilik, desa, HP), serta filter jenis usaha dan status. UMKM nonaktif tetap menyimpan riwayat, tetapi tidak dapat dipilih untuk barang masuk baru.
- **Barang masuk dari UMKM**: nomor otomatis `BM-2026-000001`, tanggal, pilih UMKM pemasok, dan beberapa barang sekaligus (nama barang, kategori, satuan, qty, harga modal, harga jual, subtotal dan total dihitung otomatis). Harga modal dan harga jual wajib > Rp 0, qty > 0, bayar langsung tidak boleh melebihi total. Nama barang yang sama digabung ke stok yang ada.
- **Stok barang UMKM**: daftar barang dengan stok, **harga modal terakhir**, **harga modal rata-rata tertimbang**, harga jual, margin (Rp dan % dari modal rata-rata), nilai stok, filter pemasok/pencarian, ubah harga jual, dan **stok opname** (stok fisik, selisih, catatan, riwayat opname).
- **Pembayaran ke pemasok UMKM**: bayar sebagian atau penuh per transaksi barang masuk (tanggal, jumlah, metode tunai/transfer, catatan). Nomor kwitansi otomatis `KWT-2026-000001`. Sisa utang dihitung otomatis **per transaksi dan per UMKM**, pembayaran **melebihi sisa ditolak**, transaksi lunas tidak dapat dibayar lagi, dan status tampil sebagai *Belum Bayar / Sebagian / Lunas*. Riwayat pembayaran dan daftar sisa utang ada di menu Pembayaran Pemasok.
- **Cetak dokumen berkop** (layout cetak yang sama, kop dari Pengaturan, cetak browser ke PDF): **Tanda Terima Barang Masuk** dari UMKM (nomor, tanggal, data UMKM, rincian barang, qty, harga, total, terbilang, status bayar, tanda tangan Penerima Koperasi dan Penyerah UMKM) dan **Kwitansi Pembayaran Pemasok UMKM** (nomor kwitansi, sudah terima dari koperasi, diterima oleh UMKM, jumlah angka dan huruf, untuk pembayaran barang masuk nomor X, rincian total/dibayar/sisa, tempat & tanggal, tanda tangan Penerima UMKM dan Bendahara Koperasi).
- **Laporan UMKM**: daftar UMKM, rekap barang masuk per periode, rekap utang per UMKM, dan riwayat pembayaran ke pemasok, dengan filter periode dan UMKM serta cetak berkop.
- **Jurnal otomatis**: barang masuk mendebit **Persediaan** sebesar total, mengkredit **Kas/Bank** untuk bayar langsung (tunai/transfer), dan mengkredit **Utang Usaha** untuk sisanya. Pembayaran ke pemasok mendebit **Utang Usaha** dan mengkredit **Kas/Bank**. Memakai akun standar yang sudah ada (30 akun), sehingga tidak ada akun baru yang perlu ditambah; jurnal tetap seimbang.
- **Hak akses**: bendahara dan super_admin kelola semua (master UMKM, harga jual, stok opname, barang masuk, pembayaran); kasir dan pengurus boleh melihat serta menambah barang masuk; ketua dan pengawas melihat serta mencetak laporan UMKM.
- **Seeder demo bebas Faker**: 10 UMKM (9 aktif, 1 nonaktif), 22 barang, 6 transaksi barang masuk dengan status lunas, sebagian, dan belum bayar beserta kwitansi pembayarannya.

### B. Riwayat Perjalanan Kendaraan dan Surat Jalan (Manajemen Aset)

- **Catat perjalanan** untuk aset aktif (kategori kendaraan ditandai pada pilihan; kolom baru **Merek/Tipe** dan **Nomor Polisi** di aset): nomor surat jalan otomatis `SJ-2026-000001`, tanggal & jam keluar, tanggal & jam kembali (opsional bila masih di jalan), tujuan (kota/tempat), tujuan penggunaan/keperluan (wajib), driver (pilih dari daftar pengguna atau tulis manual), KM sebelum berangkat, KM setelah sampai, biaya bahan bakar/lain-lain, keterangan, nama ketua (default dari Pengaturan) dan manager. **KM setelah sampai lebih kecil dari KM berangkat ditolak**; jarak tempuh dihitung otomatis bila kedua KM terisi.
- **Riwayat perjalanan**: daftar semua perjalanan dengan filter kendaraan, driver, tanggal, dan status (*Di Jalan / Selesai*), ringkasan jumlah perjalanan, yang masih di jalan, total jarak, dan total biaya. Perjalanan yang masih berstatus *di jalan* dapat **dilengkapi** dengan tanggal kembali, jam kembali, KM setelah sampai, biaya, dan keterangan.
- **Detail kendaraan**: halaman detail aset menampilkan ringkasan total jarak tempuh, perjalanan terakhir, dan tabel riwayat perjalanan kendaraan tersebut.
- **Surat Jalan berkop** memakai layout cetak: nomor, tanggal, nama aset, merek/tipe, nomor polisi, kode aset, driver, tujuan, tujuan penggunaan, jam keluar, KM berangkat, keterangan, ringkasan status & jarak, serta blok tanda tangan tiga kolom: **Mengetahui, Ketua Koperasi** (nama ketua), **Manager**, dan **Driver**.
- **Hak akses**: bendahara dan super_admin kelola semua; kasir dan pengurus boleh mencatat dan melengkapi perjalanan; ketua dan pengawas melihat riwayat dan mencetak surat jalan. Semua rute dilindungi middleware izin (`assets.trips.view`, `assets.trips.manage`).
- **Seeder demo**: 4 perjalanan untuk sepeda motor operasional (3 selesai, 1 masih di jalan).

## Fitur Potongan 6: Penyelesaian Modul

- **HPP otomatis per penjualan Unit Usaha**: setiap produk punya **harga modal** rata-rata tertimbang (diperbarui otomatis saat pembelian barang; produk lama memakai harga beli sebagai cadangan). Penjualan mencatat harga modal dan HPP per item, total HPP di data penjualan, serta **laba kotor** (total − HPP) yang tampil di detail penjualan, daftar penjualan, laporan penjualan, dan dasbor. Jurnal penjualan memakai dua pasang baris seimbang: **Kas/Bank vs Pendapatan Unit Usaha** dan **Harga Pokok Penjualan vs Persediaan** (sumber `hpp_penjualan`). Void penjualan membalik kedua jurnal sekaligus dan mengembalikan stok.
- **Jurnal otomatis biaya perjalanan kendaraan**: saat perjalanan diselesaikan dan biaya > Rp 0, dibuat jurnal **Beban Transport/Perjalanan vs Kas** (sumber `perjalanan`, referensi surat jalan). Jurnal tidak dibuat dua kali bila perjalanan dilengkapi ulang, dan biaya Rp 0 tidak dijurnal. Total biaya perjalanan tampil di riwayat perjalanan dan laporan aset. Bila akun beban transport belum ada, akun dibuat otomatis dari bagan standar.
- **Integrasi stok UMKM ke Unit Usaha (satu arah)**: dari daftar barang UMKM, tombol **Jadikan Produk Unit Usaha** menyalin nama, satuan, harga modal, harga jual, dan stok menjadi produk Unit Usaha yang tertaut ke barang UMKM. Perubahan stok UMKM (barang masuk, stok opname) dan harga jual disinkronkan otomatis ke produk Unit Usaha. Penjualan produk salinan memotong stok barang UMKM dan memakai **harga modal rata-rata UMKM** sebagai HPP; void mengembalikan stok keduanya. Pembelian dan penyesuaian stok produk salinan ditolak karena stok dikelola di menu UMKM.
- **Backup database otomatis**: tab **Pengaturan → Backup** (aktif/nonaktif, jadwal harian/mingguan, jumlah file yang disimpan) dan tombol **Backup Sekarang** yang menghasilkan file `.sql` di `storage/app/backups` tanpa package baru (dump via PDO untuk SQLite dan MySQL). Daftar backup dapat diunduh dan dihapus oleh super_admin. Command `php artisan backup:jalankan` dijadwalkan harian pukul 02.00 lewat scheduler Laravel, menghormati jadwal mingguan dan retensi, serta tercatat di log aktivitas. Panduan cron cPanel ada di bagian *Pasang di cPanel*.
- **Log aktivitas lengkap**: menu **Log Aktivitas** (khusus super_admin) menampilkan siapa, kapan, aksi, modul, dan ringkasan setiap aktivitas penting (auth, pengguna, pengaturan, anggota, simpanan, pinjaman, kas & akuntansi, unit usaha, aset, UMKM, backup, log). Tersedia filter tanggal (dari–sampai), pengguna, modul, dan pencarian, serta **ekspor CSV** sesuai filter yang juga ikut tercatat di log.
- **Lupa dan reset kata sandi lewat email/SMTP**: halaman login punya tautan **Lupa kata sandi?**; permintaan reset mengirim email berbahasa Indonesia sesuai desain aplikasi bila **Pengaturan → Email/SMTP** sudah diatur, dan menampilkan pesan jelas bila SMTP belum diatur. Tab Email/SMTP (khusus super_admin) berisi host, port, username, kata sandi, enkripsi, alamat & nama pengirim, serta tombol **Kirim Email Uji Coba**. Super_admin juga dapat melakukan **reset kata sandi manual** dari menu Pengguna (sandi ditentukan atau dibuat acak). Semua memakai fitur bawaan Laravel tanpa package tambahan.
- **Seeder, pengujian, dan dokumentasi**: seeder demo menambah 2 barang UMKM yang dijadikan produk Unit Usaha, stok tersinkron, dan 2 penjualan ber-HPP; 3 perjalanan selesai berbiaya sudah berjurnal. Test fitur baru mencakup HPP & void, jurnal perjalanan tidak dobel, integrasi stok UMKM, backup & retensi, log aktivitas & filter/ekspor, serta lupa sandi (`Mail::fake`) dan reset manual.

## Fitur Potongan 7: Keanggotaan Keluar, Pencairan Bertahap, Agunan, Restrukturisasi, dan Notifikasi WhatsApp

### A. Keanggotaan, pinjaman, dan agunan

- **Penutupan keanggotaan (anggota keluar)**: wizard di **Detail Anggota → Tutup Keanggotaan** (atau buku simpanan) menampilkan total simpanan pokok, wajib, dan sukarela. Penutupan ditolak bila masih ada pinjaman berjalan, diajukan, atau diperiksa; pinjaman lunas/ditolak tidak menghalangi. Bendahara mengisi tanggal, metode pengembalian (tunai/transfer), potongan opsional beserta keterangan (tidak boleh melebihi total simpanan), dan alasan keluar. Sistem membuat transaksi `penutupan` dengan nomor `TUT-YYYY-0001`, mengubah status anggota menjadi keluar (tanggal + alasan + riwayat di tabel `member_closures`), serta membuat jurnal otomatis **Simpanan Pokok/Wajib/Sukarela vs Kas/Bank** dan **Pendapatan Lain** untuk potongan (sumber `penutupan_simpanan`). Surat konfirmasi berkop bertanda tangan dapat dicetak. Anggota keluar ditolak saat akan mencatat transaksi simpanan baru.
- **Aktivasi kembali anggota**: bendahara/super_admin dapat mengaktifkan kembali anggota keluar/nonaktif dengan alasan wajib. Riwayat penutupan ditandai dibuka kembali. **Saldo simpanan setelah aktivasi kembali selalu dimulai dari 0**: transaksi penutupan mengimbangi seluruh saldo lama lewat rincian JSON, dan simpanan pokok boleh disetor lagi setelah penutupan terakhir.
- **Pencairan pinjaman penuh atau bertahap**: saat ketua menyetujui pengajuan, pilih mode **Penuh** (langsung cair, jadwal dibuat dari pokok penuh) atau **Bertahap** (status disetujui, saldo dicairkan 0, belum ada jadwal). Bendahara mencatat pencairan di kartu **Pencairan Pinjaman** dengan nomor `CR-YYYY-000001`, tanggal, jumlah, metode tunai/transfer, bukti opsional (PDF/JPG/PNG), dan keterangan. Setiap pencairan membuat jurnal **Kas/Bank vs Piutang Pinjaman** (sumber `pinjaman`), menampilkan sisa belum dicairkan, dan bunga/angsuran dihitung dari nilai yang benar-benar dicairkan. Pencairan berikutnya saat pinjaman berjalan menghitung ulang angsuran yang belum lunas dari pokok outstanding + jumlah baru; angsuran lunas dipertahankan. Kelebihan pencairan ditolak.
- **Agunan pinjaman**: kartu **Agunan** di detail pinjaman mencatat nama, jenis, estimasi nilai, nomor bukti, keterangan, dan foto opsional. Agunan melekat pada pinjaman; saat pinjaman lunas status agunan otomatis menjadi **Tersedia**. Bendahara dapat **mengalihkan** agunan ke pinjaman lain berstatus disetujui/berjalan (lintas anggota wajib catatan) atau **mengembalikan** agunan kepada anggota setelah pinjaman asal lunas. Setiap pengalihan/pengembalian tersimpan di riwayat (dari, ke, tanggal, alasan, catatan, petugas) dan dapat dicetak sebagai **Berita Acara Pengalihan Agunan** atau **Tanda Terima Penyerahan Agunan** berkop.
- **Restrukturisasi pinjaman**: bendahara mengajukan perubahan tenor, jenis bunga, dan bunga untuk pinjaman berstatus berjalan. Pengajuan menunggu persetujuan ketua/super_admin; pinjaman lunas dan angsuran yang baru dibayar sebagian ditolak. Setiap pengajuan menyimpan snapshot sebelum dan sesudah, lalu persetujuan menghitung ulang jadwal dari sisa pokok dengan mempertahankan angsuran yang sudah lunas. Pokok tidak berubah sehingga tidak ada jurnal penyesuaian. Pengajuan dapat ditolak dengan alasan.

### B. Notifikasi WhatsApp berbasis `wa.me`

- **Pengaturan → WhatsApp** (izin `settings.manage`): isi nomor WhatsApp koperasi, template pesan untuk 6 kejadian (simpanan masuk, penarikan, angsuran jatuh tempo, angsuran diterima, pinjaman disetujui, penutupan simpanan), dan centang aktif/nonaktif per kejadian. Placeholder yang didukung: `{nama}`, `{nomor}`, `{jumlah}`, `{tanggal}`, `{sisa}`, `{nama_koperasi}`. Template dirender dengan `strtr` dan tag HTML dibuang.
- **Hanya membuka `wa.me`**: sistem tidak mengirim pesan otomatis. Semua tautan memakai `https://wa.me/NOMOR?text=...` dan nomor `08xx` dinormalisasi menjadi `628xx` lewat `NotifikasiService`.
- **Menu Notifikasi WA** (semua peran, izin `wa.view`): menampilkan antrean dan riwayat pesan otomatis, filter jenis dan rentang tanggal, tombol **Buka WhatsApp** (membuka wa.me dengan teks siap kirim) dan **Tandai Terkirim** (izin `wa.manage` untuk ketua, bendahara, kasir). Tombol **Buat Pengingat Massal** membuat pesan pengingat untuk semua angsuran belum lunas pada pinjaman berjalan yang jatuh tempo H-3 sampai lewat jatuh tempo, tanpa duplikat.
- **Tautan WhatsApp di detail anggota, simpanan, dan pinjaman**: tombol WhatsApp membuka wa.me nomor anggota dengan pesan ringkas yang relevan. Pesan otomatis juga dibuat saat simpanan/penarikan, persetujuan pinjaman, pembayaran angsuran diterima, dan penutupan simpanan, dengan deduplikasi per jenis + referensi.
- **Seeder, pengujian, dan dokumentasi**: seeder demo menambah 1 anggota keluar melalui wizard penutupan, 1 pinjaman cair bertahap dengan 2 pencairan, 2 agunan dengan 1 pengalihan, 1 restrukturisasi disetujui, dan pesan WA otomatis. Test fitur baru mencakup penutupan dan aktivasi kembali, pencairan penuh/bertahap beserta jurnal seimbang, agunan dan cetak berita acara, restrukturisasi, pengaturan & template WA, normalisasi nomor, pengingat massal, tandai terkirim, tautan detail, serta hak akses. Izin baru di `config/akses.php`: `savings.close`, `loans.disburse`, `loans.collateral`, `loans.restructure`, `loans.restructure.approve`, `wa.view`, `wa.manage`.

## Peran dan hak akses

Diatur di `config/akses.php` dan dipakai oleh middleware `permission:`, Gate (`@can`), serta menu sidebar.

| Peran | Ringkasan hak akses |
| --- | --- |
| Super Admin | Semua izin, termasuk manajemen pengguna, hapus anggota, pengaturan, **pengaturan Email/SMTP**, **backup database**, dan **log aktivitas**. |
| Ketua | Lihat dasbor, anggota, simpanan, pinjaman, kas, unit usaha, laporan, pengguna, pengaturan; ubah pengaturan; **setujui/tolak koreksi & pembatalan simpanan**; **setujui/tolak pengajuan pinjaman**; lihat & cetak laporan UMKM serta riwayat perjalanan kendaraan/surat jalan. |
| Bendahara | Kelola simpanan (catat, wajib massal), **ajukan koreksi/pembatalan simpanan**, **periksa pengajuan pinjaman**, **ajukan & catat pembayaran pinjaman**, **batalkan/koreksi pembayaran pinjaman**, kas & akuntansi, **kelola UMKM, barang masuk, dan pembayaran pemasok UMKM**, **kelola aset dan semua perjalanan kendaraan**, pengaturan; lihat anggota dan laporan. |
| Kasir | Tambah/ubah/impor/ekspor anggota, kelola simpanan (catat & wajib massal), **ajukan pinjaman dan catat pembayaran angsuran**, lihat kas & akuntansi, input kas masuk/keluar, kelola unit usaha (penjualan, pembelian, stok, setoran), lihat dan tambah barang masuk UMKM, catat dan lengkapi perjalanan kendaraan, lihat laporan & RAT. Tidak bisa jurnal manual, bagan akun, tutup buku, finalisasi SHU, void penjualan, mengelola master UMKM/pembayaran pemasok, atau mengelola aset. |
| Pengurus (Operator) | Tambah/ubah/impor/ekspor anggota, kelola simpanan (catat & wajib massal), **ajukan pinjaman dan catat pembayaran angsuran**, kelola unit usaha, lihat dan tambah barang masuk UMKM, catat dan lengkapi perjalanan kendaraan, siapkan RAT, lihat laporan. Tidak bisa hapus anggota, memeriksa/menyetujui pinjaman, mengelola master UMKM/pembayaran pemasok, atau mengelola aset. |
| Pengawas | Hanya lihat: dasbor, anggota, simpanan (termasuk buku simpanan & cetak bukti), pinjaman (termasuk jadwal angsuran, simulasi, kartu pinjaman & kwitansi), kas & akuntansi, unit usaha, manajemen aset, riwayat perjalanan kendaraan & surat jalan, laporan & RAT, laporan UMKM, pengaturan (tanpa tombol ubah). |

## Akun demo

Semua akun memakai kata sandi: `Koperasi123!`

| Peran | Email | Nama pengguna |
| --- | --- | --- |
| Super Admin | `superadmin@koperasi.test` | `admin` |
| Ketua | `ketua@koperasi.test` | `ketua` |
| Bendahara | `bendahara@koperasi.test` | `bendahara` |
| Kasir | `kasir@koperasi.test` | `kasir` |
| Pengurus (Operator) | `pengurus@koperasi.test` | `pengurus` |
| Pengawas | `pengawas@koperasi.test` | `pengawas` |

> Sebelum dipakai serius, ganti kata sandi akun demo dan nonaktifkan akun yang tidak perlu.

## Teknologi dan struktur

- **Laravel 13**, PHP 8.3+, MySQL (produksi) / SQLite (lokal & test), `pdo_mysql`, `zip`, `dom`, `gd`, `fileinfo`, `mbstring` untuk fitur unggah gambar dan XLSX.
- **Tampilan**: Blade + `resources/css/app.css` (CSS murni, variabel CSS untuk tema) + `resources/js/app.js` (± 2 KB untuk sidebar HP, konfirmasi hapus, dan pratinjau tema), dibundel Vite. Hasil build ada di `public/build` dan **ikut di-commit**. Tidak ada CDN atau font eksternal.
- **Tanpa Filament, Redis, Octane, Docker, atau Tailwind**.
- **Siap cPanel**: folder `vendor/` hasil `composer install --no-dev` dan `public/build` disertakan di repo, jadi di server tidak perlu menjalankan Composer maupun Node. Untuk pengembangan lokal, jalankan `composer install` untuk memasang kembali paket dev (PHPUnit, Pint).
- **Unggahan** (logo, kop surat, QRIS, foto anggota) disimpan di `public/uploads/` sehingga tidak memerlukan `php artisan storage:link`.
- **Tabel**: `users`, `settings`, `members`, `savings_transactions`, `savings_corrections`, `loans`, `loan_installments`, `loan_payments`, `activity_logs` (migrasi di `database/migrations`). Kolom/tabel modul simpanan ditambahkan lewat migrasi baru `2026_12_30_000001_add_savings_module.php`, modul pinjaman lewat `2026_12_31_000001_add_loans_module.php`, dan penyelesaian potongan 6 lewat `2027_01_06_000001_add_penyelesaian_modules.php` (kolom `harga_modal`, `umkm_product_id`, `sale_items.harga_modal`, `sales.total_hpp`, `activity_logs.modul`); migrasi lama tidak diubah.
- **Potongan 6**: `App\Services\AccountingService` (akun HPP `5-1201`, jurnal HPP, jurnal perjalanan, pembalikan penjualan), `App\Services\BusinessService` & `App\Services\UmkmService` (HPP rata-rata, integrasi stok UMKM), `App\Support\BackupService` & command `backup:jalankan`, `App\Support\EmailKoperasi` & `App\Mail\ResetPasswordKoperasi`/`EmailUji`, `App\Support\ActivityLogger` (modul otomatis), serta controller `SettingEmailController`, `BackupController`, `ActivityLogController`, dan `Auth\ForgotPasswordController`.
- **Modul simpanan**: `App\Services\SavingsService` (aturan bisnis simpanan, koreksi, wajib massal), `App\Services\SavingsNumberGenerator` (nomor `SIM-TAHUN-URUT`), `SavingsController` & `SavingsCorrectionController`.
- **Modul pinjaman**: `App\Services\LoanService` (simulasi, pengajuan, persetujuan berjenjang, jadwal flat/efektif, denda, pelunasan dipercepat, pembatalan pembayaran), `App\Services\LoanNumberGenerator` (nomor `PIN-TAHUN-URUT` dan `BYR-TAHUN-URUT`), `LoanController` & `LoanPaymentController`, model `Loan`, `LoanInstallment`, `LoanPayment`.
- **Hak akses**: `config/akses.php` (peran, izin, menu modul). **Nilai default pengaturan, tema, dan aksen**: `config/koperasi.php`.
- **Pengaturan**: disimpan di tabel `settings` lewat `App\Support\Pengaturan` (dengan cache).
- **Impor/ekspor**: `App\Support\SpreadsheetReader`, `App\Support\SpreadsheetWriter`, `App\Services\MemberImportService`.

## Pasang di lokal

Prasyarat: PHP 8.3+ (ekstensi `zip`, `gd`, `pdo_sqlite`/`pdo_mysql`, `dom`, `mbstring`, `fileinfo`), Composer, dan Node.js 20+ (hanya jika ingin mengubah CSS/JS).

```bash
git clone https://github.com/badrurojak09-collab/erp-koperasi-desa.git
cd erp-koperasi-desa

composer install
cp .env.example .env
php artisan key:generate

# .env.example default SQLite. Sesuaikan APP_ENV=local dan APP_DEBUG=true bila perlu.
touch database/database.sqlite
php artisan migrate:fresh --seed

php artisan serve
```

Buka `http://127.0.0.1:8000`, masuk dengan `superadmin@koperasi.test` / `Koperasi123!`.

Mengubah CSS/JS:

```bash
npm install
npm run build     # hasil ke public/build, commit bila berubah
```

Menjalankan test:

```bash
php artisan test
```

## Pasang di cPanel

Repo sudah berisi `vendor/` (tanpa paket dev) dan `public/build`, sehingga tidak perlu Composer/npm di server.

1. Di cPanel **Git™ Version Control** (atau unggah ZIP lalu ekstrak), clone/unggah repo ke folder di luar `public_html`, misalnya `/home/NAMA/erp-koperasi-desa`.
2. Buat database dan pengguna MySQL di cPanel, lalu catat nama database, pengguna, dan sandinya.
3. Di **Domains / Subdomains**, arahkan *Document Root* ke `/home/NAMA/erp-koperasi-desa/public`.
4. Salin `.env.example` menjadi `.env`, lalu isi:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda`
   - `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
   - `APP_KEY` (salin dari `.env` lokal yang sudah berisi `key:generate`, atau jalankan `php artisan key:generate --force` di Terminal cPanel).
5. Pastikan PHP yang dipakai domain adalah 8.3 atau lebih tinggi (disarankan 8.5) dengan ekstensi `pdo_mysql`, `zip`, `gd`, `fileinfo`, `mbstring`, `openssl`, `xml`, `dom`, `curl`, `ctype`, `tokenizer`.
6. Lewat Terminal cPanel (atau SSH), dari folder aplikasi jalankan:

   ```bash
   php artisan migrate --force --seed
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

   `--seed` hanya untuk data demo. Untuk koperasi sungguhan, jalankan `php artisan migrate --force` saja (atau seed lalu ganti akun & data).
7. Pastikan folder `storage/` dan `bootstrap/cache/` dapat ditulis oleh PHP (umumnya 755–775). Folder `public/uploads/` harus dapat ditulis untuk unggahan logo/foto/QRIS.
8. Buka domain, masuk dengan akun super admin, lalu lengkapi **Pengaturan** dan ganti kata sandi.

### Backup otomatis dan cron cPanel

Backup dapat dibuat manual dari **Pengaturan → Backup → Backup Sekarang**, atau otomatis lewat scheduler Laravel. Di cPanel, buka **Cron Jobs** lalu tambahkan satu baris cron (ganti `NAMA` dan path PHP sesuai akun cPanel):

```bash
* * * * * /usr/local/bin/php /home/NAMA/erp-koperasi-desa/artisan schedule:run >> /dev/null 2>&1
```

Bila path PHP berbeda, cek dengan `which php` di Terminal cPanel (umumnya `/usr/local/bin/php` atau `/opt/cpanel/ea-php85/root/usr/bin/php`). Scheduler menjalankan `backup:jalankan` setiap hari pukul 02.00; command menghormati pilihan **harian/mingguan**, status aktif, dan jumlah file yang disimpan di **Pengaturan → Backup**. File backup berada di `storage/app/backups/` (pastikan folder dapat ditulis PHP) dan dapat diunduh lewat halaman Backup. Untuk menjalankan backup sekali tanpa menunggu jadwal: `php artisan backup:jalankan --paksa`.

### Email/SMTP dan reset kata sandi

Setelah pengaturan SMTP diisi di **Pengaturan → Email/SMTP**, gunakan tombol **Kirim Email Uji Coba** untuk memastikan koneksi email berjalan. Tanpa pengaturan SMTP, tautan **Lupa kata sandi?** tetap ada tetapi menampilkan pesan bahwa email belum diatur; super_admin tetap dapat mereset kata sandi pengguna secara manual lewat menu **Pengguna**.

Jika ingin memperbarui kode: `git pull` (atau unggah ulang), lalu `php artisan config:cache && php artisan route:cache && php artisan view:cache`. Tidak ada aset CDN yang perlu diatur.

## Impor dan ekspor anggota

- Unduh template di **Data Anggota → Impor → Template XLSX / CSV**.
- Kolom yang dikenali: `NIK`, `Nama`, `Tempat Lahir`, `Tanggal Lahir`, `Jenis Kelamin`, `Alamat`, `RT`, `RW`, `Desa`, `Kecamatan`, `Pekerjaan`, `No HP`, `Tanggal Masuk`, `Status`.
- Kolom `NIK` dan `Nama` wajib ada. Tanggal menerima `YYYY-MM-DD` atau `DD/MM/YYYY`. Jenis kelamin `L`/`P` (atau Laki-laki/Perempuan). Status `aktif`/`nonaktif`/`keluar` (kosong = aktif).
- Baris dengan data tidak valid atau NIK ganda dilewati dan dilaporkan di halaman hasil impor. Nomor anggota diisi otomatis.
- Ekspor XLSX/CSV menghasilkan kolom yang sama ditambah `Nomor Anggota` di depan, mengikuti filter yang sedang aktif.

## Hal yang belum ada

Semua modul yang direncanakan (Simpanan, Pinjaman, Kas & Akuntansi + SHU, Unit Usaha, Laporan & RAT, Manajemen Aset, UMKM, dan Riwayat Perjalanan Kendaraan) sudah tersedia dan tidak ada halaman placeholder.

Fitur pendukung yang belum dibuat: ekspor PDF selain lewat cetak browser. Notifikasi WhatsApp memakai tautan `wa.me` sehingga pengiriman tetap dilakukan manual oleh petugas (belum ada integrasi API WhatsApp resmi).

## Lisensi

MIT.
