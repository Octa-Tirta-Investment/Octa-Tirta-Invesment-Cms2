# Panduan Deploy ke cPanel (Langkah demi Langkah)

Panduan ini ditulis untuk pemilik website (bukan programmer). Ikuti berurutan. Jangan menghapus
website lama sebelum website baru terbukti jalan.

> **Pembaruan 21 Desember 2026:** Paket terbaru `octa-cms-siap-deploy.zip` (kode terbaru + aset
> admin `public/build` + seluruh unggahan) dan dump database terbaru `octa_cms.sql` (23 tabel,
> 2 akun admin, 8 halaman, 58 settings, 12 mitra) sudah disiapkan di `D:\Octa tirta Invesment\`.
> Saat ini `octatirtainvestment.com` masih dilayani GitHub Pages; uji dulu di hosting cPanel sebelum
> memindahkan DNS. Langkah pindah DNS dari Cloudflare ada di **Bagian 13**. Jangan pernah mengunggah
> file `.env` dari komputer ke hosting.

## 0. Tiga pertanyaan yang perlu dijawab dulu

Sebelum mulai, siapkan jawaban dari penyedia hosting / cPanel:

1. **Versi PHP berapa yang tersedia?** Aplikasi ini wajib **PHP 8.3 atau lebih baru** (PHP 8.2 tidak cukup).
2. **Apakah ada Terminal / SSH di cPanel?** Terminal dipakai untuk menjalankan 1–2 perintah
   (`key:generate` dan `optimize`). Kalau tidak ada, lihat cara cadangan di Bagian 7.
3. **Apakah document root (folder utama domain) bisa diubah?**
   - **Bisa** → pakai **Opsi A** (paling aman dan disarankan).
   - **Tidak bisa / harus tetap `public_html`** → pakai **Opsi B**.

Catat juga jawaban hosting untuk:

- Document root sekarang: `______________________` (biasanya `/home/USER/public_html`)
- Nama user cPanel: `______________________`
- Path PHP 8.3 (jika ada Terminal): `______________________` (mis. `php`, `/usr/local/bin/ea-php83`,
  atau `/opt/cpanel/ea-php83/root/usr/bin/php`). Cek dengan `php -v` di Terminal.

## 1. File yang sudah disiapkan

Di komputer, di folder `D:\Octa tirta Invesment\`:

| File | Isi | Dipakai untuk |
|---|---|---|
| `octa-cms-siap-deploy.zip` | Aplikasi lengkap + `vendor/` + aset admin + `public/uploads/` (35 MB foto lama + foto baru). **Tanpa** `.env`, `node_modules`, `legacy`, `.git`. | Diunggah ke hosting |
| `octa_cms.sql` | Dump database lokal: tabel + seluruh data + akun admin. | Diimpor lewat phpMyAdmin |

**Penting soal `octa_cms.sql`:** file ini berisi akun admin `admin@contoh.com` (beserta password
hash-nya) dan seluruh data website. Jangan dibagikan ke orang lain. Setelah impor berhasil dan Anda
bisa login, **segera ganti password admin** (Bagian 8).

> Jangan mengunggah file `.env` dari komputer. File `.env` akan dibuat baru di hosting (Bagian 6).

## 2. Wajib: BACKUP website lama sebelum menyentuh apa pun

> **Catatan (21 Des 2026):** Saat ini `octatirtainvestment.com` dilayani **GitHub Pages** (DNS
> Cloudflare mengarah ke IP GitHub `185.199.108.153`, `185.199.109.153`, `185.199.110.153`,
> `185.199.111.153`). Folder `public_html` di cPanel mungkin kosong atau berisi website lama.
> Tetap backup `public_html` lama, dan **catat pengaturan DNS Cloudflare** sebelum diubah nanti
> (lihat Bagian 13 untuk rollback).

1. Login ke cPanel.
2. Buka **File Manager**.
3. Buka folder `public_html` (atau folder document root domain Anda).
4. Klik **Select All** lalu **Compress** → pilih **Zip Archive** → simpan sebagai
   `backup-public-html-lama.zip` di luar `public_html` (mis. di `/home/USER/backup/`).
5. Klik kanan `backup-public-html-lama.zip` → **Download** ke komputer. Simpan baik-baik.
   Ini adalah kunci untuk **rollback** (Bagian 10) bila deploy gagal.
6. Jika website lama punya database MySQL, buka **phpMyAdmin**, pilih database lama, klik **Export**,
   pilih **Quick / SQL**, klik **Go**, simpan file `.sql` ke komputer.
7. (Opsional) klik **Backup Wizard** di cPanel → **Backup** → unduh **Home Directory** dan
   **MySQL Databases** untuk cadangan tambahan.

Jangan lanjut sebelum backup selesai dan tersimpan di komputer.

## 3. Atur PHP 8.3 dan batas unggah

1. Di cPanel, buka **MultiPHP Manager** (atau **Select PHP Version** / **PHP Selector**).
2. Pilih domain `octatirtainvestment.com` (dan `www` bila ada), pilih **PHP 8.3** (atau 8.4 bila tersedia),
   klik **Apply** / **Set as current**.
3. Buka **MultiPHP INI Editor** (atau **PHP Options** / **Select PHP Version > Options**), pilih domain,
   lalu isi nilai berikut:

   | Pengaturan | Nilai |
   |---|---|
   | `upload_max_filesize` | `64M` |
   | `post_max_size` | `80M` |
   | `max_execution_time` | `180` |
   | `max_input_time` | `180` |
   | `memory_limit` | `512M` |

   Klik **Apply** / **Save**. Ini wajib supaya admin bisa mengunggah foto sampai 50 MB dan video 20 MB.
4. Pastikan ekstensi PHP berikut aktif (biasanya sudah aktif; centang bila ada menu ekstensi):
   `intl`, `mbstring`, `pdo_mysql`, `fileinfo`, `gd`, `zip`, `openssl`, `curl`, `dom`, `xml`,
   `bcmath`, `exif`, `opcache`.

Jika hosting tidak menyediakan PHP 8.3, minta hosting menaikkan versi PHP atau pindah ke paket yang
mendukung PHP 8.3+. Jangan paksakan di PHP 8.2 — aplikasi akan error.

## 4. Buat database dan user MySQL baru

1. Di cPanel, buka **MySQL Databases**.
2. Di **Create New Database**, isi nama, mis. `octacms` → cPanel menampilkan nama lengkap
   `USER_octacms`. Klik **Create Database**.
3. Di **MySQL Users → Add New User**, isi nama user, mis. `admin`, dan password kuat (simpan di catatan
   aman). Klik **Create User** → nama lengkap menjadi `USER_admin`.
4. Di **Add User To Database**, pilih user dan database tadi, klik **Add**, centang **ALL PRIVILEGES**,
   klik **Make Changes**.
5. Catat untuk Bagian 6:

   - `DB_DATABASE` = `______________________` (pakai nama lengkap, mis. `USER_octacms`)
   - `DB_USERNAME` = `______________________` (mis. `USER_admin`)
   - `DB_PASSWORD` = `______________________`
   - `DB_HOST` = biasanya `localhost`

Jangan memakai database lama untuk CMS baru. Buat database baru supaya website lama tetap utuh.

## 5. Impor database

1. Di cPanel, buka **phpMyAdmin**.
2. Klik database baru yang tadi dibuat (di panel kiri).
3. Klik tab **Import**.
4. Klik **Choose File** → pilih `octa_cms.sql` dari komputer.
5. Pastikan **Character set** = `utf8mb4`, **Format** = `SQL`.
6. Klik **Import** / **Go**.
7. Tunggu sampai muncul pesan sukses. Di panel kiri harus ada tabel antara lain:
   `activity_logs`, `certificates`, `menu_items`, `pages`, `page_sections`, `partners`, `people`,
   `person_placements`, `portfolio_images`, `portfolios`, `posts`, `services`, `settings`, `users`
   (total 23 tabel termasuk tabel sistem Laravel).
8. Cek data cepat: klik tabel `settings` → seharusnya ada 58 baris; tabel `pages` → 8 baris;
   tabel `partners` → 12 baris; tabel `users` → 2 baris (`admin@contoh.com` dan
   `Kholiq@gmail.com`). Tabel `migrations` harus memuat
   `2026_12_20_000019_add_caption_to_partners_table`.

**Jangan** mengimpor `octa_cms.sql` ke database yang sudah berisi tabel lain (akan muncul error
"table already exists"). Jika terjadi error, kosongkan database baru itu (drop semua tabelnya) lalu
impor ulang, atau buat database baru lagi.

## 6. Unggah aplikasi

### Opsi A — Document root BISA diubah (disarankan)

1. Di cPanel, buka **File Manager**. Masuk ke folder home cPanel (`/home/USER/`), **bukan** ke
   `public_html`.
2. Klik **Upload**, pilih `octa-cms-siap-deploy.zip`, tunggu selesai, kembali ke File Manager.
3. Klik kanan file zip → **Extract** ke `/home/USER/`. Setelah selesai, akan ada folder
   `/home/USER/octa-cms/` (di dalamnya ada `app/`, `public/`, `vendor/`, `.env.example`, dst.).
   Hapus zip setelah berhasil diekstrak.
4. Pastikan struktur akhirnya: `/home/USER/octa-cms/public/index.php` ada.
5. Di cPanel, buka **Domains** (atau **Subdomains** / **Addon Domains**), klik domain
   `octatirtainvestment.com` → **Manage** / edit. Ubah **Document Root** menjadi:
   `/home/USER/octa-cms/public` → simpan.
   (Jika cPanel tidak mengizinkan edit document root di menu Domains, berarti Anda harus memakai
   Opsi B.)
6. Folder `public_html` lama **tidak dihapus** — biarkan utuh sebagai cadangan.
7. Lanjut ke Bagian 6.5 (izin folder) lalu Bagian 7 (`.env`).

### Opsi B — Document root TIDAK bisa diubah (tetap `public_html`)

Di opsi ini, aplikasi diletakkan **di luar** `public_html`, dan hanya isi folder `public` yang
disalin ke `public_html`.

1. Upload `octa-cms-siap-deploy.zip` ke `/home/USER/` lewat **File Manager**, lalu **Extract** di
   sana sehingga menjadi `/home/USER/octa-cms/`. Hapus zip setelah selesai.
2. Di `/home/USER/octa-cms/public/`, pilih semua isi berikut lalu **Copy** ke `/home/USER/public_html/`:
   - `.htaccess`
   - `index.php`
   - `favicon.ico`
   - `robots.txt`
   - folder `css/`
   - folder `js/`
   - folder `fonts/`
   - folder `images/`
   - folder `uploads/` (termasuk subfolder `legacy/` dan `people/`)

   Pastikan saat menyalin, isi folder masuk ke dalam `public_html/` (bukan folder `public` di dalam
   `public_html`). Jika File Manager menanyakan overwrite, centang **Overwrite existing files**.
3. **Pindahkan/rename file website lama** di `public_html/` yang tidak dipakai CMS baru supaya tidak
   mengganggu, terutama `index.html`, `*_files/`, `blog/`, `Images/`, dan CSS/JS lama. Cara paling aman:
   buat folder `/home/USER/backup-file-lama/` lalu pindahkan file lama ke sana — **jangan hapus**.
   Wajib: tidak boleh ada `index.html` di `public_html/`, karena bisa mengambil alih tampilan dari
   `index.php`.
4. Edit `/home/USER/public_html/index.php` (klik kanan → **Edit**), ganti isinya dengan:

   ```php
   <?php

   use Illuminate\Foundation\Application;
   use Illuminate\Http\Request;

   define('LARAVEL_START', microtime(true));

   // Determine if the application is in maintenance mode...
   if (file_exists($maintenance = __DIR__.'/../octa-cms/storage/framework/maintenance.php')) {
       require $maintenance;
   }

   // Register the Composer autoloader...
   require __DIR__.'/../octa-cms/vendor/autoload.php';

   // Bootstrap Laravel and handle the request...
   /** @var Application $app */
   $app = require_once __DIR__.'/../octa-cms/bootstrap/app.php';

   // Supaya Laravel tahu folder publik ada di public_html
   $app->usePublicPath(__DIR__);

   $app->handleRequest(Request::capture());
   ```

   Simpan. Path `../octa-cms/...` benar bila folder aplikasi Anda `/home/USER/octa-cms` dan
   `public_html` ada di `/home/USER/public_html`.
5. Di `.env` (Bagian 7), wajib isi baris `UPLOADS_ROOT=/home/USER/public_html/uploads` (ganti `USER`
   dengan username cPanel Anda). Ini membuat unggahan admin masuk ke `public_html/uploads` dan tetap
   bisa diakses lewat alamat `/uploads/...`.
6. Lanjut ke Bagian 6.5 lalu Bagian 7.

### 6.5. Izin folder (kedua opsi)

Lewat **File Manager**: klik kanan folder → **Permissions**:

- `/home/USER/octa-cms/storage` → **755** atau **775** (centang *Recurse into subdirectories* →
  *Apply to directories only* / *Apply to files only* sesuai menu; paling mudah: isi 775 untuk folder,
  664 untuk file, centang recurse).
- `/home/USER/octa-cms/bootstrap/cache` → **775** (rekursif, tanpa hapus isi).
- Folder uploads:
  - Opsi A: `/home/USER/octa-cms/public/uploads` → **775** rekursif.
  - Opsi B: `/home/USER/public_html/uploads` → **775** rekursif.

Kalau ada Terminal, cukup jalankan (ganti `USER`):

```bash
cd /home/USER/octa-cms
chmod -R 775 storage bootstrap/cache
# Opsi A:
chmod -R 775 public/uploads
# Opsi B (pakai salah satu sesuai pilihan Anda):
# chmod -R 775 /home/USER/public_html/uploads
```

## 7. Buat file `.env` dan APP_KEY

1. Di **File Manager**, buka `/home/USER/octa-cms/`.
2. Pastikan **Show Hidden Files (dotfiles)** aktif (menu Settings / ikon gear).
3. Klik kanan `.env.example` → **Copy** → nama baru `.env` (satu folder yang sama).
4. Klik kanan `.env` → **Edit**. Isi/sesuaikan baris berikut (jangan menambah spasi di sekitar `=`;
   nilai yang ada spasi diberi tanda kutip):

   ```dotenv
   APP_NAME="CMS Octa Tirta"
   APP_ENV=production
   APP_KEY=
   APP_DEBUG=false
   APP_URL=https://octatirtainvestment.com

   APP_LOCALE=id
   APP_FALLBACK_LOCALE=en
   APP_FAKER_LOCALE=id_ID

   APP_MAINTENANCE_DRIVER=file
   BCRYPT_ROUNDS=12

   LOG_CHANNEL=stack
   LOG_STACK=single
   LOG_DEPRECATIONS_CHANNEL=null
   LOG_LEVEL=warning

   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=USER_octacms
   DB_USERNAME=USER_admin
   DB_PASSWORD=password_database_anda

   SESSION_DRIVER=database
   SESSION_LIFETIME=120
   SESSION_ENCRYPT=false
   SESSION_PATH=/
   SESSION_DOMAIN=null

   BROADCAST_CONNECTION=log
   FILESYSTEM_DISK=local
   QUEUE_CONNECTION=sync
   CACHE_STORE=database

   MAIL_MAILER=log
   MAIL_FROM_ADDRESS="no-reply@octatirtainvestment.com"
   MAIL_FROM_NAME="${APP_NAME}"

   # Khusus Opsi B (document root tetap public_html), hapus tanda # dan ganti USER:
   # UPLOADS_ROOT=/home/USER/public_html/uploads
   ```

   Catatan:
   - Ganti `APP_URL` dengan domain asli (pakai `https://` bila SSL aktif).
   - Ganti `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` dengan data dari Bagian 4.
   - `MAIL_MAILER=log` berarti email tidak benar-benar dikirim (aman untuk awal). Bila nanti mau
     memakai fitur lupa password, minta data SMTP cPanel lalu ganti `MAIL_MAILER=smtp` dan isi
     `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`.
   - **Opsi A:** biarkan `UPLOADS_ROOT` tetap sebagai komentar (diawali `#`).
   - **Opsi B:** wajib isi `UPLOADS_ROOT=/home/USER/public_html/uploads` sesuai username Anda.
   - Jangan memberi spasi setelah `=`; jangan pakai titik koma di akhir baris.
5. Simpan `.env`.

### Membuat APP_KEY

**Jika ada Terminal di cPanel:**

1. Buka **Terminal**.
2. Jalankan:

   ```bash
   cd /home/USER/octa-cms
   php -v
   ```

   Pastikan yang tampil PHP 8.3+ (mis. `PHP 8.3.x`). Jika `php` masih 8.2, pakai path PHP 8.3 dari
   pertanyaan Bagian 0, misalnya `/usr/local/bin/ea-php83`.
3. Jalankan (ganti `php` dengan path PHP 8.3 bila perlu):

   ```bash
   php artisan key:generate --force
   php artisan optimize
   ```

   `key:generate` akan mengisi `APP_KEY=` di `.env` secara otomatis. `optimize` mempercepat website
   dengan menyimpan cache konfigurasi, rute, dan tampilan.
4. Selesai. Lanjut ke Bagian 8.

**Jika TIDAK ada Terminal:**

- Cara 1: buka **Cron Jobs** di cPanel → **Add New Cron Job** → pilih *Once Per Minute* atau
  *Once Per Five Minutes*, isi Command dengan (ganti path PHP 8.3 dan USER):

  ```bash
  cd /home/USER/octa-cms && /usr/local/bin/ea-php83 artisan key:generate --force
  ```

  Klik **Add New Cron Job**, tunggu 1–2 menit, lalu buka `.env` lewat File Manager. Pastikan baris
  `APP_KEY=` sudah berisi `base64:...`. **Hapus cron job itu** setelah selesai. Untuk `optimize`,
  lakukan hal yang sama dengan perintah `cd /home/USER/octa-cms && /usr/local/bin/ea-php83 artisan optimize`.
- Cara 2: minta bantuan support hosting menjalankan perintah
  `cd /home/USER/octa-cms && php artisan key:generate --force` (dan `php artisan optimize`).
- Tanpa `APP_KEY`, website akan error 500. Jangan mengosongkan `APP_KEY` setelah terisi.

## 8. Uji website dan amankan akun admin

1. Buka `https://octatirtainvestment.com` di browser (mode penyamaran / Incognito agar tidak memakai
   cache lama). Pastikan:
   - Beranda tampil lengkap dengan foto, logo mitra, dan menu.
   - Halaman Tentang Kami, Manajemen, Tim Ahli, Layanan, Portofolio, Blog, Hubungi Kami terbuka.
   - Alamat `/sitemap.xml` terbuka.
   - Tidak ada pesan error.
2. Buka `https://octatirtainvestment.com/admin`.
   - Halaman login harus menampilkan logo hijau + nama lengkap **PT. OCTA TIRTA INVESTMENT**.
3. Login memakai akun admin yang ada di database (salah satu dari dua akun:
   `admin@contoh.com` atau `Kholiq@gmail.com`) dengan password yang sudah Anda gunakan
   sebelumnya. Jika lupa password, minta bantuan pengelola proyek.
4. **Segera ganti password dan email admin**: klik nama di kanan atas → **Profil** → ubah password
   menjadi kuat dan ganti email ke email perusahaan → **Simpan**.
5. Uji admin sebentar:
   - Buka **Halaman** (`/admin/halaman`) — daftar halaman harus terbuka tanpa error.
   - Buka **Data Orang** (`/admin/data-orang`) dan **Artikel** (`/admin/artikel`) — foto/artikel tampil.
   - Buka **Pengaturan → Umum & Kontak**, ubah satu teks kecil, simpan, lihat hasilnya di website
     publik, lalu kembalikan bila perlu.
   - Coba unggah 1 foto kecil di **Mitra** atau **Data Orang**, simpan, dan pastikan gambarnya muncul.
6. Setelah login berhasil, **hapus file instalasi dari server**:
   - Hapus `octa_cms.sql` dan `octa-cms-siap-deploy.zip` dari folder home hosting (jangan biarkan
     bisa diunduh).
   - Pastikan `.env` ada di `/home/USER/octa-cms/.env` (di luar `public_html`) dan tidak bisa diakses
     lewat browser (`https://domainanda.com/.env` harus 404/403).
7. Aktifkan SSL/HTTPS di cPanel (**SSL/TLS Status** → Run AutoSSL) bila belum aktif, lalu pastikan
   `APP_URL` memakai `https://` dan buka ulang website.

## 9. Backup rutin setelah live

Lakukan minimal seminggu sekali (atau setiap selesai menambah artikel/foto penting):

1. **Database**: cPanel → **phpMyAdmin** → pilih database CMS → **Export** → **Quick / SQL** →
   **Go** → simpan `.sql` ke komputer.
2. **File uploads**: File Manager → kompres folder `uploads/` (Opsi A:
   `/home/USER/octa-cms/public/uploads/`; Opsi B: `/home/USER/public_html/uploads/`) menjadi zip lalu
   unduh.
3. **File `.env`**: unduh salinan `/home/USER/octa-cms/.env` dan simpan di tempat aman (berisi
   password database; jangan disimpan di folder publik).
4. **Cadangan penuh**: cPanel → **Backup Wizard** → **Backup** → **Home Directory** dan
   **MySQL Databases**, unduh.

Simpan cadangan di komputer dan/atau Google Drive perusahaan. Jangan hanya mengandalkan server.

## 10. Rollback: kembali ke website lama bila deploy gagal

Jika website baru error, tidak tampil, atau Anda ingin membatalkan deploy, lakukan ini (jangan panik,
website lama masih utuh di backup):

### Jika memakai Opsi A (document root diubah)

1. Login cPanel → **Domains** (atau menu tempat Anda mengubah document root).
2. Ubah **Document Root** domain kembali ke `/home/USER/public_html` (folder website lama) → simpan.
3. Buka `https://octatirtainvestment.com` dengan mode Incognito. Website lama akan tampil lagi karena
   folder `public_html` lama belum pernah dihapus.
4. (Opsional) Ganti nama folder `/home/USER/octa-cms` menjadi `octa-cms-gagal` untuk memeriksa
   penyebabnya nanti, atau biarkan dulu.
5. Jika untuk sementara ingin mematikan CMS baru tanpa menghapus file, cukup lakukan langkah 1–2.

### Jika memakai Opsi B (document root tetap `public_html`)

1. Login cPanel → **File Manager** → masuk ke `/home/USER/`.
2. Ganti nama `public_html` menjadi `public_html-cms-gagal` (agar file CMS baru tidak hilang dan bisa
   diperiksa).
3. Buat folder baru bernama `public_html`.
4. Upload `backup-public-html-lama.zip` (hasil Bagian 2) ke dalam `/home/USER/`, lalu **Extract** ke
   `/home/USER/public_html/`. Pastikan isi website lama (`index.html`, folder gambar, CSS, JS, dst.)
   kembali berada langsung di dalam `public_html/`.
5. Buka `https://octatirtainvestment.com` dengan mode Incognito. Website lama harus tampil lagi.
6. Jika database lama juga berubah/terganggu: buka **phpMyAdmin**, pilih database lama, klik **Import**,
   impor file `.sql` backup database lama dari Bagian 2. (Kalau Anda membuat database **baru** untuk CMS
   seperti disarankan, database lama sebenarnya tidak tersentuh dan langkah ini tidak diperlukan.)

### Jika gagal di tengah proses

- Jangan menghapus apa pun lagi. Selesaikan rollback sesuai Opsi A/B di atas, pastikan website lama
  tampil, baru perbaiki penyebabnya dan ulangi deploy dari awal.
- Jika lupa password admin CMS baru: minta bantuan pengelola proyek; jangan menghapus database.

## 11. Masalah umum dan solusinya

| Gejala | Kemungkinan penyebab | Solusi |
|---|---|---|
| Halaman putih / Error 500 | PHP masih 8.2, `APP_KEY` kosong, izin folder, atau `.env` salah | Cek `storage/logs/laravel.log` lewat File Manager; pastikan MultiPHP PHP 8.3; isi `APP_KEY`; periksa `storage` & `bootstrap/cache` 775 |
| Muncul "SQLSTATE... Unknown database" | `DB_DATABASE` di `.env` belum sama dengan nama lengkap database | Samakan dengan nama `USER_nama` dari cPanel (Bagian 4) |
| Website lama masih tampil | `index.html` lama masih ada, atau cache browser | Hapus/pindahkan `index.html` lama dari `public_html`; buka dengan Incognito |
| Tampilan admin rusak (tanpa CSS/JS) | Folder `public/css`, `public/js`, `public/fonts` tidak ikut terunggah | Salin ulang folder tersebut dari paket; Opsi B salin ke `public_html/` |
| Gambar/foto tidak muncul | `uploads/` tidak ikut disalin, `UPLOADS_ROOT` salah (Opsi B), atau izin tidak bisa ditulis | Pastikan `uploads/legacy` dan `uploads/people` ada; Opsi B isi `UPLOADS_ROOT=/home/USER/public_html/uploads`; chmod 775 |
| Gagal unggah foto besar | Batas PHP hosting masih kecil | Ulangi Bagian 3 (`upload_max_filesize=64M`, `post_max_size=80M`, `memory_limit=512M`); setelah ubah, `php artisan optimize` bila ada Terminal |
| Admin 403 / tidak bisa login | `APP_URL` salah, sesi database error, atau password salah | Samakan `APP_URL` dengan domain; pastikan database berisi tabel `sessions`; coba Incognito; kalau lupa password, minta bantuan pengelola |
| Error setelah mengubah `.env` | Konfigurasi lama masih ter-cache | Jalankan `php artisan optimize` (atau `optimize:clear`) lewat Terminal/Cron, lalu reload |
| Halaman lama 404 padahal sebelumnya ada | `.htaccess` lama tertimpa | Kembalikan `.htaccess` lama dari backup, atau pastikan `.htaccess` Laravel ada di document root (`public/.htaccess`) |

## 12. Daftar periksa akhir

- [ ] Backup `public_html` lama + database lama sudah diunduh ke komputer.
- [ ] PHP 8.3+ aktif, ekstensi lengkap, `upload_max_filesize=64M`, `post_max_size=80M`,
      `max_execution_time=180`, `memory_limit=512M`.
- [ ] Database baru dibuat, user ditambahkan dengan ALL PRIVILEGES, `octa_cms.sql` berhasil diimpor.
- [ ] Aplikasi diekstrak di `/home/USER/octa-cms`; document root diarahkan ke `.../public` (Opsi A)
      atau isi `public/` disalin ke `public_html` + `index.php` disesuaikan + `UPLOADS_ROOT` diisi
      (Opsi B).
- [ ] Izin `storage`, `bootstrap/cache`, dan folder uploads sudah 775.
- [ ] `.env` dibuat dengan `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, data database
      benar, dan `APP_KEY` sudah terisi.
- [ ] `php artisan optimize` sudah dijalankan (bila ada Terminal/Cron).
- [ ] Website publik dan `/admin` diuji di browser Incognito.
- [ ] Password admin sudah diganti dan email admin sudah diubah ke email perusahaan.
- [ ] File `octa_cms.sql` dan zip paket sudah dihapus dari server.
- [ ] Backup rutin dijadwalkan.
- [ ] DNS Cloudflare dicatat sebelum diubah; setelah cutover, domain mengarah ke IP hosting cPanel
      dan AutoSSL/HTTPS aktif.
- [ ] Perubahan dari admin terbukti tampil di `https://octatirtainvestment.com`.
- [ ] GitHub Pages dibiarkan utuh untuk rollback minimal 1–2 minggu; Railway tidak diperpanjang
      setelah hosting cPanel stabil.

## 13. Pindah domain dari GitHub Pages ke cPanel (cutover DNS)

Lakukan ini **setelah** aplikasi di cPanel lolos uji (Bagian 8), bukan sebelumnya. DNS diatur di
**Cloudflare** (domain `octatirtainvestment.com`). Jangan mengubah record MX, TXT, atau email.

1. **Catat DNS lama** (untuk rollback): di Cloudflare → DNS → Records, catat/cuplik layar:
   - A record `@` / `octatirtainvestment.com` → 4 IP GitHub Pages: `185.199.108.153`,
     `185.199.109.153`, `185.199.110.153`, `185.199.111.153`.
   - CNAME record `www` (biasanya ke `octatir-...github.io` atau GitHub Pages).
2. **Siapkan IP hosting cPanel**: di cPanel buka **Server Information** / **Domains** dan salin
   *Shared IP Address* (alamat IP server hosting Anda).
3. **Tes lewat subdomain sementara (disarankan)**: di cPanel buat subdomain
   `cms.octatirtainvestment.com` dengan document root yang sama seperti aplikasi (Opsi A:
   `/home/USER/octa-cms/public`). Di Cloudflare tambahkan A record `cms` → IP hosting dengan
   Proxy **DNS only** (awan abu-abu). Tunggu beberapa menit, buka `https://cms.octatirtainvestment.com`.
   Untuk tes, isi sementara `APP_URL=https://cms.octatirtainvestment.com` di `.env` lalu jalankan
   `php artisan optimize` (jika ada Terminal). Uji halaman publik, login admin, dan satu perubahan.
   Setelah lolos, ubah `APP_URL` kembali ke `https://octatirtainvestment.com` dan jalankan
   `php artisan optimize` lagi. (Pengguna Opsi B bisa melewati tes subdomain dan langsung ke langkah 4
   dengan memastikan backup sudah aman.)
4. **Ganti DNS utama**: di Cloudflare, ubah A record `@` (dan `www` bila perlu) agar mengarah ke
   IP hosting cPanel. Hapus empat A record GitHub Pages untuk root domain. Set **Proxy status =
   DNS only (awan abu-abu)** dulu agar validasi SSL cPanel/AutoSSL mudah.
5. **Aktifkan HTTPS**: di cPanel buka **SSL/TLS Status** → **Run AutoSSL** untuk
   `octatirtainvestment.com` dan `www`. Tunggu sampai status SSL aktif. Pastikan `.env` berisi
   `APP_URL=https://octatirtainvestment.com` dan `APP_ENV=production`, lalu jalankan
   `php artisan optimize` (atau minta support hosting bila tidak ada Terminal). Setelah SSL aktif,
   Anda boleh menyalakan proxy Cloudflare (awan oranye) dengan SSL/TLS mode **Full (strict)**.
6. **Uji akhir**: buka `https://octatirtainvestment.com` dan `https://www.octatirtainvestment.com`
   di mode Incognito; pastikan halaman publik, `/admin`, login, simpan data, dan unggah foto
   berjalan. Cek `https://octatirtainvestment.com/up` bila perlu.
7. **Rollback cepat bila bermasalah**: di Cloudflare kembalikan A record `@` ke empat IP GitHub
   Pages di atas (dan CNAME `www` seperti semula). Tunggu beberapa menit; website statis GitHub
   Pages akan tampil lagi selama file di GitHub Pages tidak dihapus. Jangan hapus data cPanel.
8. **Setelah stabil**: biarkan GitHub Pages utuh 1–2 minggu sebagai cadangan, lalu hentikan
   perpanjangan Railway (tidak perlu bayar lagi). Simpan backup `octa_cms.sql` dan folder uploads.

## 14. Catatan: build aset admin untuk Docker/Railway

Panel admin memakai `viteTheme()` (`resources/css/filament/admin/theme.css`), jadi
`public/build/manifest.json` wajib ada. Folder `public/build` tidak di-commit ke Git
(diabaikan `.gitignore`), karena itu `Dockerfile` membangunnya otomatis saat image dibuat:

1. Tahap `vendor` — `composer install` untuk mendapatkan CSS Filament di `vendor/`.
2. Tahap `assets` — `npm ci` + `npm run build` memakai `vendor/` dari tahap `vendor`.
3. Tahap PHP — menyalin hasil `public/build` dari tahap `assets` ke `/var/www/html/public/build`.

Tanpa tahap ini halaman `/admin` (termasuk `/admin/login`) akan gagal dengan error 500
"Vite manifest not found". Untuk deploy ke cPanel biasa (tanpa Docker), jalankan
`npm run build` di komputer lalu ikut unggah folder `public/build/`.

**Catatan paket 21 Des 2026:** `octa-cms-siap-deploy.zip` yang disiapkan sudah berisi folder
`public/build/`, sehingga siap langsung diunggah ke cPanel. Jalankan `npm run build` hanya bila
Anda mengubah CSS/JS tema admin di komputer sebelum membuat paket baru.
