# ERP Koperasi Desa

Aplikasi web untuk **Koperasi Desa/Kelurahan** dan unit simpan pinjamnya. Dibangun dengan Laravel 13, PHP 8.3+ (siap untuk PHP 8.5 dan MySQL di cPanel), tampilan Blade + CSS murni (tanpa CDN, tanpa framework CSS berat), responsif untuk HP dan desktop, serta seluruh antarmuka berbahasa Indonesia.

Ini adalah **potongan pertama** dari beberapa potongan: fondasi aplikasi yang sudah berjalan utuh (login, peran, pengaturan, master anggota, impor/ekspor, dasbor), dengan menu modul berikutnya sudah disiapkan.

## Fitur Potongan 1

- **Autentikasi**: masuk dengan email atau nama pengguna + kata sandi, akun aktif/nonaktif, pembatasan percobaan masuk, ganti kata sandi sendiri, keluar dengan aman.
- **Manajemen pengguna dan peran**: `super_admin`, `ketua`, `bendahara`, `kasir`, `pengurus` (operator), `pengawas` (hanya lihat laporan). Daftar peran dan hak akses ada di satu tempat: [`config/akses.php`](config/akses.php).
- **Pengaturan koperasi**: nama, alamat, desa/kecamatan/kabupaten/provinsi, badan hukum (nama & nomor), tanggal berdiri, ketua/bendahara/sekretaris, logo, kop surat, QRIS statis, periode/tahun buku, tarif simpanan pokok, simpanan wajib per bulan, bunga pinjaman default, denda keterlambatan, tema (Krem Ivory default, Terang, Gelap), dan 6 pilihan warna aksen (Hijau Hutan default, Zamrud, Biru Laut, Cokelat Kopi, Merah Marun, Ungu Tua).
- **Master anggota**: nomor anggota otomatis format `ANG-2026-0001` (urut per tahun, mengikuti tahun tanggal masuk), data pribadi lengkap (NIK 16 digit, nama, tempat/tanggal lahir, jenis kelamin, alamat, RT/RW, desa, kecamatan, pekerjaan, no HP), tanggal masuk, status aktif/nonaktif/keluar, foto opsional, catatan, pencarian, dan filter (status, desa, jenis kelamin).
- **Impor/ekspor anggota**: XLSX dan CSV **tanpa package tambahan** (memakai ekstensi PHP `zip` dan `dom` yang tersedia di cPanel). Tersedia unduh template XLSX/CSV, hasil impor berisi ringkasan dan alasan baris yang dilewati, ekspor mengikuti filter aktif.
- **Dasbor**: jumlah anggota (aktif dan baru bulan ini), total simpanan, pinjaman berjalan beserta sisa pokok, total pinjaman disalurkan, grafik batang 6 bulan terakhir (SVG/CSS murni, tanpa library chart), aktivitas terbaru, anggota terbaru, dan ringkasan periode aktif.
- **Menu modul siap isi**: Simpanan, Pinjaman, Kas & Akuntansi, Unit Usaha, Laporan sudah punya menu, hak akses, dan halaman placeholder. Tabel dasar `savings_transactions` dan `loans` beserta data contoh sudah ada untuk kebutuhan dasbor.
- **Seeder demo bebas Faker**: data koperasi desa yang wajar (6 pengguna untuk setiap peran, 48 anggota, simpanan pokok/wajib/sukarela/penarikan, pinjaman, aktivitas, pengaturan). Package `fakerphp/faker` tidak ada di `composer.json`.
- **Pengujian**: 55 test fitur (auth, akses peran, CRUD & nomor anggota, pengaturan, impor/ekspor, manajemen pengguna, dasbor, seeder).

## Peran dan hak akses

Diatur di `config/akses.php` dan dipakai oleh middleware `permission:`, Gate (`@can`), serta menu sidebar.

| Peran | Ringkasan hak akses |
| --- | --- |
| Super Admin | Semua izin, termasuk manajemen pengguna, hapus anggota, dan pengaturan. |
| Ketua | Lihat dasbor, anggota, simpanan, pinjaman, kas, unit usaha, laporan, pengguna, pengaturan; ubah pengaturan. |
| Bendahara | Kelola simpanan, pinjaman, kas & akuntansi, pengaturan; lihat anggota dan laporan. |
| Kasir | Tambah/ubah/impor/ekspor anggota, kelola simpanan, lihat pinjaman dan laporan. |
| Pengurus (Operator) | Tambah/ubah/impor/ekspor anggota, lihat simpanan, pinjaman, unit usaha, laporan. Tidak bisa hapus anggota. |
| Pengawas | Hanya lihat: dasbor, anggota, simpanan, pinjaman, kas, unit usaha, laporan, pengaturan (tanpa tombol ubah). |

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
- **Tabel**: `users`, `settings`, `members`, `savings_transactions`, `loans`, `activity_logs` (migrasi di `database/migrations`).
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

## Modul yang belum ada (potongan berikutnya)

Menu, hak akses, dan halaman placeholder sudah tersedia di `/modul/...`:

- **Simpanan**: pencatatan setoran/penarikan, buku simpanan anggota, bukti transaksi. (Tabel dasar `savings_transactions` dan data contoh sudah ada untuk dasbor.)
- **Pinjaman**: pengajuan & persetujuan, jadwal angsuran, pembayaran, denda, kartu pinjaman. (Tabel dasar `loans` dan data contoh sudah ada untuk dasbor.)
- **Kas & Akuntansi**: buku kas, jurnal umum, buku besar, neraca saldo, laba rugi, neraca.
- **Unit Usaha**: kasir penjualan, stok, setoran hasil usaha.
- **Laporan**: laporan anggota, simpanan, pinjaman/tunggakan, keuangan, SHU.
- Fitur pendukung lain yang belum dibuat: cetak/ekspor PDF dengan kop surat, persetujuan berjenjang, notifikasi WhatsApp, backup otomatis, log audit lengkap, dan reset kata sandi lewat email.

## Lisensi

MIT.
