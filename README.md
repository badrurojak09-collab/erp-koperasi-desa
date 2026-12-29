# ERP Koperasi Desa

Aplikasi web untuk **Koperasi Desa/Kelurahan** dan unit simpan pinjamnya. Dibangun dengan Laravel 13, PHP 8.3+ (siap untuk PHP 8.5 dan MySQL di cPanel), tampilan Blade + CSS murni (tanpa CDN, tanpa framework CSS berat), responsif untuk HP dan desktop, serta seluruh antarmuka berbahasa Indonesia.

Ini adalah **potongan pertama sampai keempat**: fondasi aplikasi (login, peran, pengaturan, master anggota, impor/ekspor, dasbor), **modul Simpanan**, **modul Pinjaman**, **Kas & Akuntansi + SHU**, **Unit Usaha**, **Laporan & RAT**, dan **Manajemen Aset**. Semua menu modul sudah punya halaman nyata (tidak ada placeholder).

## Fitur Potongan 1

- **Autentikasi**: masuk dengan email atau nama pengguna + kata sandi, akun aktif/nonaktif, pembatasan percobaan masuk, ganti kata sandi sendiri, keluar dengan aman.
- **Manajemen pengguna dan peran**: `super_admin`, `ketua`, `bendahara`, `kasir`, `pengurus` (operator), `pengawas` (hanya lihat laporan). Daftar peran dan hak akses ada di satu tempat: [`config/akses.php`](config/akses.php).
- **Pengaturan koperasi**: nama, alamat, desa/kecamatan/kabupaten/provinsi, badan hukum (nama & nomor), tanggal berdiri, ketua/bendahara/sekretaris, logo, kop surat, QRIS statis, periode/tahun buku, tarif simpanan pokok, simpanan wajib per bulan, bunga pinjaman default, denda keterlambatan, tema (Krem Ivory default, Terang, Gelap), dan 6 pilihan warna aksen (Hijau Hutan default, Zamrud, Biru Laut, Cokelat Kopi, Merah Marun, Ungu Tua).
- **Master anggota**: nomor anggota otomatis format `ANG-2026-0001` (urut per tahun, mengikuti tahun tanggal masuk), data pribadi lengkap (NIK 16 digit, nama, tempat/tanggal lahir, jenis kelamin, alamat, RT/RW, desa, kecamatan, pekerjaan, no HP), tanggal masuk, status aktif/nonaktif/keluar, foto opsional, catatan, pencarian, dan filter (status, desa, jenis kelamin).
- **Impor/ekspor anggota**: XLSX dan CSV **tanpa package tambahan** (memakai ekstensi PHP `zip` dan `dom` yang tersedia di cPanel). Tersedia unduh template XLSX/CSV, hasil impor berisi ringkasan dan alasan baris yang dilewati, ekspor mengikuti filter aktif.
- **Dasbor**: jumlah anggota (aktif dan baru bulan ini), total simpanan, pinjaman berjalan beserta sisa pokok, total pinjaman disalurkan, grafik batang 6 bulan terakhir (SVG/CSS murni, tanpa library chart), aktivitas terbaru, anggota terbaru, dan ringkasan periode aktif.
- **Seeder demo bebas Faker**: data koperasi desa yang wajar (6 pengguna untuk setiap peran, 48 anggota, simpanan pokok/wajib/sukarela/penarikan, pinjaman, aktivitas, pengaturan). Package `fakerphp/faker` tidak ada di `composer.json`.
- **Menu modul siap isi**: pada potongan 1 menu modul berikutnya masih berupa placeholder; sejak potongan 4 semuanya sudah menjadi halaman nyata.
- **Pengujian**: 123 test fitur (auth, akses peran, CRUD & nomor anggota, pengaturan, impor/ekspor, manajemen pengguna, dasbor, seeder, Simpanan, Pinjaman, Kas & Akuntansi + SHU, Unit Usaha, Laporan & RAT, Manajemen Aset).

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

- **Bagan akun (COA)**: 30 akun standar koperasi (aset, kewajiban, ekuitas, pendapatan, beban) yang dapat ditambah dan diubah (kode, nama, jenis, saldo normal, tanda akun kas/bank, status aktif). Akun yang sudah dipakai jurnal tidak dapat dihapus.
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

## Peran dan hak akses

Diatur di `config/akses.php` dan dipakai oleh middleware `permission:`, Gate (`@can`), serta menu sidebar.

| Peran | Ringkasan hak akses |
| --- | --- |
| Super Admin | Semua izin, termasuk manajemen pengguna, hapus anggota, dan pengaturan. |
| Ketua | Lihat dasbor, anggota, simpanan, pinjaman, kas, unit usaha, laporan, pengguna, pengaturan; ubah pengaturan; **setujui/tolak koreksi & pembatalan simpanan**; **setujui/tolak pengajuan pinjaman**. |
| Bendahara | Kelola simpanan (catat, wajib massal), **ajukan koreksi/pembatalan simpanan**, **periksa pengajuan pinjaman**, **ajukan & catat pembayaran pinjaman**, **batalkan/koreksi pembayaran pinjaman**, kas & akuntansi, pengaturan; lihat anggota dan laporan. |
| Kasir | Tambah/ubah/impor/ekspor anggota, kelola simpanan (catat & wajib massal), **ajukan pinjaman dan catat pembayaran angsuran**, lihat kas & akuntansi, input kas masuk/keluar, kelola unit usaha (penjualan, pembelian, stok, setoran), lihat laporan & RAT. Tidak bisa jurnal manual, bagan akun, tutup buku, finalisasi SHU, void penjualan, atau manajemen aset. |
| Pengurus (Operator) | Tambah/ubah/impor/ekspor anggota, kelola simpanan (catat & wajib massal), **ajukan pinjaman dan catat pembayaran angsuran**, kelola unit usaha, siapkan RAT, lihat laporan. Tidak bisa hapus anggota, memeriksa/menyetujui pinjaman, atau manajemen aset. |
| Pengawas | Hanya lihat: dasbor, anggota, simpanan (termasuk buku simpanan & cetak bukti), pinjaman (termasuk jadwal angsuran, simulasi, kartu pinjaman & kwitansi), kas & akuntansi, unit usaha, manajemen aset, laporan & RAT, pengaturan (tanpa tombol ubah). |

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
- **Tabel**: `users`, `settings`, `members`, `savings_transactions`, `savings_corrections`, `loans`, `loan_installments`, `loan_payments`, `activity_logs` (migrasi di `database/migrations`). Kolom/tabel modul simpanan ditambahkan lewat migrasi baru `2026_12_30_000001_add_savings_module.php` dan modul pinjaman lewat `2026_12_31_000001_add_loans_module.php`; migrasi lama tidak diubah.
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

Jika ingin memperbarui kode: `git pull` (atau unggah ulang), lalu `php artisan config:cache && php artisan route:cache && php artisan view:cache`. Tidak ada aset CDN yang perlu diatur.

## Impor dan ekspor anggota

- Unduh template di **Data Anggota → Impor → Template XLSX / CSV**.
- Kolom yang dikenali: `NIK`, `Nama`, `Tempat Lahir`, `Tanggal Lahir`, `Jenis Kelamin`, `Alamat`, `RT`, `RW`, `Desa`, `Kecamatan`, `Pekerjaan`, `No HP`, `Tanggal Masuk`, `Status`.
- Kolom `NIK` dan `Nama` wajib ada. Tanggal menerima `YYYY-MM-DD` atau `DD/MM/YYYY`. Jenis kelamin `L`/`P` (atau Laki-laki/Perempuan). Status `aktif`/`nonaktif`/`keluar` (kosong = aktif).
- Baris dengan data tidak valid atau NIK ganda dilewati dan dilaporkan di halaman hasil impor. Nomor anggota diisi otomatis.
- Ekspor XLSX/CSV menghasilkan kolom yang sama ditambah `Nomor Anggota` di depan, mengikuti filter yang sedang aktif.

## Hal yang belum ada

Semua modul yang direncanakan (Simpanan, Pinjaman, Kas & Akuntansi + SHU, Unit Usaha, Laporan & RAT, Manajemen Aset) sudah tersedia dan tidak ada halaman placeholder.

Fitur pendukung yang belum dibuat: ekspor PDF selain lewat cetak browser, penutupan simpanan anggota keluar, pencairan pinjaman bertahap, pengalihan agunan, HPP persediaan otomatis per penjualan, notifikasi WhatsApp, backup otomatis, log audit lengkap, dan reset kata sandi lewat email.

## Lisensi

MIT.
