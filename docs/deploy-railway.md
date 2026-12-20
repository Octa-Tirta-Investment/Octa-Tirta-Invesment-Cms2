# Panduan Deploy `octa-cms` ke Railway

Panduan ini untuk deploy aplikasi Laravel `octa-cms` (PHP 8.3 + Filament 5 + MySQL)
ke Railway sampai bisa diakses publik. Project tidak memakai Node/`package.json`;
aset admin Filament dihasilkan otomatis di dalam Docker saat build.

> **Status live saat ini (21 Des 2026):** https://octa-cms-production-fe2ac0ac.up.railway.app
> (project `octa-cms` dibuat ulang, service web `octa-cms`, MySQL `MySQL`, volume
> `octa-cms-volume` di `/var/www/html/public/uploads`). Project lama sudah dihapus; database dan
> unggahan dipindahkan dari project lama (backup lokal: `../railway-backup-2026-12-21/`).
> Migrasi `000019` (kolom `caption` Mitra) berjalan otomatis lewat `start.sh`.
> Source GitHub `Octa-Tirta-Investment/Octa-Tirta-Invesment-Cms2` branch `main`.
> **Custom domain `octatirtainvestment.com` sengaja dilepas dari Railway** dan tetap dilayani
> website statis GitHub Pages; Railway dipakai untuk admin/staging dulu. Login admin memakai akun
> dari dump `octa_cms.sql` (segera ganti password setelah login pertama).

## 1. File deploy yang sudah disiapkan

| File | Fungsi |
|---|---|
| `Dockerfile` | Image PHP 8.3.27 Apache + ekstensi `intl`, `mbstring`, `pdo_mysql`, `fileinfo`, `gd`, `zip`, `openssl`, `curl`, `dom`, `xml`, `bcmath`, `exif`, `opcache`; menjalankan `composer install --no-dev`, `php artisan filament:assets`, dan menyalin `public/uploads` ke seed image. |
| `start.sh` | Entrypoint: membuat folder runtime, menyalin seed uploads ke volume tanpa menimpa file yang sudah ada, `storage:link`, `config:cache`, `route:cache`, `view:cache`, memaksa hanya `mpm_prefork` (menghindari `AH00534: More than one MPM loaded` di runtime VM Railway), lalu menjalankan Apache di document root `public/` pada port `$PORT`. |
| `docker/apache-vhost.conf` | Virtual host Apache ke `/var/www/html/public`, blokir eksekusi PHP di `public/uploads`. |
| `docker/php.ini` | Batas produksi: `memory_limit=512M`, `upload_max_filesize=64M`, `post_max_size=80M`, `max_execution_time=180`, OPcache. |
| `railway.json` | Builder Dockerfile, healthcheck `/up`, restart policy. |
| `.dockerignore` | Tidak mengirim `.env`, `vendor/`, `tests/`, `docs/`, `.git`, `node_modules` ke build. |

Perubahan kode aplikasi hanya 2 file:
- `bootstrap/app.php` — percaya reverse proxy Railway (`X-Forwarded-*`) untuk HTTPS/IP/host.
- `app/Providers/AppServiceProvider.php` — `URL::forceScheme('https')` saat `APP_ENV=production`.

## 2. Environment Variables di service Web Railway

Buat service web dulu, lalu isi di tab **Variables** (Web service → Variables → New Variable / Raw Editor).
Nilai referensi `${{MySQL.MYSQLHOST}}` mengasumsikan nama service database adalah **MySQL**.
Jika nama service database Anda berbeda (mis. `mysql` atau `railway-mysql`), sesuaikan bagian depannya
(atau klik **Add Reference** lalu pilih variabel dari service MySQL).

| Variabel | Nilai | Catatan |
|---|---|---|
| `APP_NAME` | `PT. OCTA TIRTA INVESTMENT` | Nama aplikasi |
| `APP_ENV` | `production` | Wajib |
| `APP_DEBUG` | `false` | Jangan `true` di produksi |
| `APP_KEY` | `base64:...` | Generate baru (lihat perintah di bawah) |
| `APP_URL` | `https://DOMAIN-RAILWAY-ANDA` | Isi setelah domain dibuat, tanpa garis miring akhir |
| `APP_LOCALE` | `id` | |
| `APP_FALLBACK_LOCALE` | `en` | |
| `APP_FAKER_LOCALE` | `id_ID` | |
| `APP_MAINTENANCE_DRIVER` | `file` | |
| `BCRYPT_ROUNDS` | `12` | |
| `LOG_CHANNEL` | `stack` | |
| `LOG_STACK` | `single` | |
| `LOG_LEVEL` | `warning` | |
| `DB_CONNECTION` | `mysql` | |
| `DB_HOST` | `${{MySQL.MYSQLHOST}}` | Referensi variabel service MySQL |
| `DB_PORT` | `${{MySQL.MYSQLPORT}}` | |
| `DB_DATABASE` | `${{MySQL.MYSQLDATABASE}}` | Biasanya `railway` |
| `DB_USERNAME` | `${{MySQL.MYSQLUSER}}` | |
| `DB_PASSWORD` | `${{MySQL.MYSQLPASSWORD}}` | |
| `SESSION_DRIVER` | `database` | Tabel `sessions` sudah ada di dump |
| `SESSION_LIFETIME` | `120` | |
| `SESSION_ENCRYPT` | `false` | |
| `SESSION_PATH` | `/` | |
| `SESSION_DOMAIN` | `null` | |
| `SESSION_SECURE_COOKIE` | `true` | Railway HTTPS |
| `BROADCAST_CONNECTION` | `log` | |
| `FILESYSTEM_DISK` | `local` | |
| `QUEUE_CONNECTION` | `sync` | Tidak perlu worker/queue |
| `CACHE_STORE` | `database` | Tabel `cache` sudah ada |
| `MAIL_MAILER` | `log` | Ganti ke SMTP nanti bila perlu email |
| `MAIL_FROM_ADDRESS` | `no-reply@octatirtainvestment.com` | |
| `MAIL_FROM_NAME` | `PT. OCTA TIRTA INVESTMENT` | |
| `PORT` | `8080` | Samakan dengan target port domain Railway |

**Jangan isi `UPLOADS_ROOT`** untuk deploy Railway yang memakai volume di
`/var/www/html/public/uploads`; default disk `uploads` sudah menunjuk ke `public/uploads`.

Generate `APP_KEY` baru dari komputer lokal (jangan pakai `APP_KEY` lokal untuk produksi,
dan jangan pernah commit nilainya):

```bash
cd "D:\Octa tirta Invesment\octa-cms"
D:/tools/php83/php.exe artisan key:generate --show
```

Copy hasil `base64:...` ke variabel `APP_KEY` di Railway. Jangan mengganti `APP_KEY` setelah
website berjalan (semua sesi login akan keluar).

## 3. Langkah klik demi klik di Dashboard Railway

### A. Buat project dan service MySQL

1. Login ke <https://railway.app> → **New Project**.
2. Pilih **Deploy from GitHub repo** (lihat Bagian 4 untuk push kode ke GitHub) atau
   **Empty Project** dulu jika ingin menyiapkan database/volume lebih awal.
3. Setelah project ada: klik **+ New** → **Database** → **Add MySQL**. Tunggu sampai service
   MySQL selesai dibuat (status Active/Deploying selesai).
4. Klik service **MySQL** → tab **Variables** → catat nama variabel (`MYSQLHOST`, `MYSQLPORT`,
   `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD`). Nama service sebaiknya `MySQL` agar referensi
   `${{MySQL.MYSQLHOST}}` di Bagian 2 langsung cocok. Jika perlu rename: service MySQL →
   **Settings** → **Service Name** → `MySQL` → Save.

### B. Tambahkan service Web

- **Jika dari GitHub:** di project → **+ New** → **GitHub Repo** → pilih repo → branch `main`
  (atau branch yang Anda push). Railway mendeteksi `Dockerfile`/`railway.json` otomatis.
  Beri nama service `web` (Settings → Service Name).
- **Jika memakai Railway CLI:** lihat Bagian 5; setelah login, jalankan `railway up` dari folder proyek.

### C. Pasang Railway Volume untuk `public/uploads` (WAJIB agar upload tidak hilang)

1. Klik service **web** → tab **Settings** → bagian **Volumes** → **+ Add Volume**
   (atau tombol **+ Volume** di service).
2. Isi **Mount path**: `/var/www/html/public/uploads` → **Add/Attach**.
3. Ukuran default cukup (1 GB); 45 foto lama + unggahan baru tetap aman.
4. Lakukan ini **sebelum** admin mengunggah foto baru. Tanpa volume, file unggahan baru
   disimpan di disk container sementara dan **hilang saat redeploy/restart**.
5. Saat container pertama kali jalan dengan volume kosong, `start.sh` otomatis menyalin 45 file
   bawaan image (foto lama + 2 foto pemilik) ke volume. Pada restart/redeploy berikutnya,
   `cp -n` tidak menimpa file yang sudah ada sehingga unggahan pemilik tetap aman.

### D. Buat domain publik

1. Klik service **web** → **Settings** → **Networking** → **Generate Domain**.
2. Jika diminta port, isi **8080** (sama dengan variabel `PORT`). Railway memberi alamat seperti
   `https://octa-cms-production.up.railway.app`.
3. Copy alamat lengkap dengan `https://`, lalu isi ke variabel `APP_URL` di service **web**
   (Bagian 2). Hapus garis miring di akhir URL.

### E. Isi Environment Variables

1. Klik service **web** → tab **Variables**.
2. Tambahkan semua variabel dari Bagian 2 (bisa satu per satu atau **Raw Editor**).
3. Untuk `DB_*`, gunakan referensi variabel dari service MySQL (mis.
   `DB_HOST` = `${{MySQL.MYSQLHOST}}`). Di UI Railway Anda juga bisa klik **Add Reference**
   lalu pilih variabel MySQL yang sesuai.
4. Klik **Deploy/Redeploy** bila Railway belum otomatis redeploy setelah variabel diubah.

### F. Impor database `octa_cms.sql`

Lakukan setelah service MySQL aktif (boleh sebelum atau sesudah web deploy; jika situs dibuka
sebelum impor, akan muncul error 500 sampai database berisi).

**Cara 1 — MySQL client di Windows (paling cepat):**

1. Klik service **MySQL** → **Settings** → **Networking** → aktifkan **TCP Proxy** /
   **Public Networking** (tombol Generate/Enable).
2. Buka tab **Variables** service MySQL (atau halaman **Connect**), salin nilai:
   - host publik (`MYSQLPUBLICHOST` / host di Connect),
   - port publik (`MYSQLPUBLICPORT` / port di Connect),
   - user (`MYSQLUSER`), password (`MYSQLPASSWORD`), database (`MYSQLDATABASE`, biasanya `railway`).
3. Buka **Command Prompt / Git Bash** di Windows dan jalankan (ganti HOST, PORT, USER, DATABASE):

   ```bash
   "C:\xampp\mysql\bin\mysql.exe" -h HOST -P PORT -u USER -p DATABASE < "D:\Octa tirta Invesment\octa_cms.sql"
   ```

   Ketik password MySQL Railway saat diminta (tidak tampil di layar), lalu Enter.
4. Verifikasi:

   ```bash
   "C:\xampp\mysql\bin\mysql.exe" -h HOST -P PORT -u USER -p DATABASE -e "SHOW TABLES; SELECT COUNT(*) AS users FROM users; SELECT COUNT(*) AS pages FROM pages; SELECT COUNT(*) AS settings FROM settings;"
   ```

   Hasil yang benar: **23 tabel**, `users=1`, `pages=8`, `settings=58`.

**Cara 2 — aplikasi GUI (MySQL Workbench / DBeaver / TablePlus):**

1. Buat koneksi baru memakai host/port/user/password/database publik dari langkah 1–2.
2. Buka database target (`railway` atau sesuai `MYSQLDATABASE`).
3. Menu **Server/File → Import/Execute SQL** → pilih `D:\Octa tirta Invesment\octa_cms.sql` → jalankan.
4. Cek jumlah tabel dan baris seperti di atas.

**Cara 3 — Railway CLI** (jika MySQL client ada di PATH):

```bash
npx --yes @railway/cli login
npx --yes @railway/cli link
npx --yes @railway/cli connect MySQL
```

Setelah terhubung, impor file SQL dari dalam prompt MySQL dengan perintah `SOURCE` (path Windows
perlu disesuaikan) atau gunakan Cara 1.

**Penting:** dump berisi akun admin `admin@contoh.com` beserta password lokal. Setelah login
pertama di Railway, segera ganti password admin (Profil di kanan atas) dan ganti email ke email
perusahaan. Setelah impor selesai, Anda bisa mematikan kembali TCP Proxy MySQL agar database
tidak terbuka ke publik.

### G. Uji website publik dan admin

1. Buka `https://DOMAIN-RAILWAY-ANDA/` di browser mode Incognito. Pastikan beranda, menu,
   foto, dan halaman lain tampil.
2. Buka `https://DOMAIN-RAILWAY-ANDA/up` → harus **200** (healthcheck Laravel).
3. Buka `https://DOMAIN-RAILWAY-ANDA/admin/login`:
   - Logo hijau + nama **PT. OCTA TIRTA INVESTMENT** harus tampil.
   - Login dengan `admin@contoh.com` dan password admin lokal terakhir.
   - Ganti password & email admin segera.
4. Uji halaman admin: **Halaman**, **Data Orang**, **Tim Ahli**, **Sertifikat**, **Mitra**,
   **Artikel**, **Portofolio**, **Layanan** — semuanya harus terbuka tanpa error.
5. Uji foto lama: buka `https://DOMAIN-RAILWAY-ANDA/uploads/legacy/2.jpeg` dan
   `https://DOMAIN-RAILWAY-ANDA/uploads/people/7i5rpL01g2Up1Hdr90e7Fz9KmmrWrfvUZFdQ2kii.jpg` → 200.
6. Uji unggah: unggah 1 foto kecil di **Mitra** atau **Data Orang**, simpan, pastikan foto tampil.
7. Uji persistence: klik **Redeploy/Restart** service web di Railway, tunggu aktif, lalu buka lagi
   foto yang baru diunggah — harus tetap ada (karena tersimpan di volume
   `/var/www/html/public/uploads`).
8. Bila ada error: buka service **web** → **Deployments** → klik deployment terbaru →
   **View Logs**; periksa pesan `Octa CMS siap di port ...` atau error PHP/start.sh.

## 4. Menghubungkan kode ke GitHub (jika deploy via GitHub)

Repo lokal proyek ada di `D:\Octa tirta Invesment\octa-cms`. Perubahan Tahap 7–8 dan file
Railway **belum di-commit**; lakukan dari komputer:

```bash
cd "D:\Octa tirta Invesment\octa-cms"
git status --short
git add -A
git commit -m "Siap deploy Railway: Dockerfile, start.sh, konfigurasi produksi"
git branch -M main
git remote add origin https://github.com/USERNAME/NAMA-REPO.git
git push -u origin main
```

Catatan:
- `.gitignore` mengabaikan `vendor/`, `public/css/filament`, `public/js/filament`,
  `public/fonts/filament`, `.env`; itu aman karena Dockerfile menjalankan
  `composer install` dan `php artisan filament:assets` saat build.
- Pastikan `public/uploads/` (termasuk `public/uploads/people/`) dan `public/images/logo-octa.png`
  ikut ter-commit; `git add -A` akan memasukkannya. Jangan pernah commit `.env`.
- Setelah push, di Railway pilih repo + branch `main`; setiap push berikutnya otomatis
  redeploy. Untuk perubahan variabel lingkungan tidak perlu push ulang; Railway akan redeploy
  otomatis (bila tidak, klik **Redeploy**).

## 5. Alternatif: deploy lewat Railway CLI (tanpa GitHub)

Railway CLI bisa dipakai setelah login akun Railway:

```bash
cd "D:\Octa tirta Invesment\octa-cms"

# 1) Login sekali (akan membuka browser atau memberi link device-code)
npx --yes @railway/cli login

# 2) Buat project + service web baru lalu deploy folder lokal ini
npx --yes @railway/cli up -y --new --name octa-cms

# 3) Tambahkan database MySQL
npx --yes @railway/cli add --database mysql --service MySQL

# 4) Tambahkan volume uploads ke service web (jalankan volume list untuk nama service web)
npx --yes @railway/cli volume list --json
npx --yes @railway/cli volume add --service octa-cms --mount-path /var/www/html/public/uploads

# 5) Buat domain publik (isi port 8080)
npx --yes @railway/cli domain --service octa-cms --port 8080
```

Untuk variabel lingkungan lewat CLI (lebih mudah lewat dashboard karena banyak variabel dan
referensi MySQL):

```bash
npx --yes @railway/cli variable set APP_ENV=production --service octa-cms --skip-deploys
npx --yes @railway/cli variable set APP_DEBUG=false --service octa-cms --skip-deploys
# ... lanjutkan variabel lain; gunakan tanda kutip tunggal di bash untuk nilai berisi ${{...}}
```

Setelah semua variabel terisi, deploy ulang dengan `npx @railway/cli up -y --service octa-cms`
atau klik **Redeploy** di dashboard.

## 6. Backup dan keamanan

- **Backup database**: Railway MySQL → **Data** / **Connect** → ekspor berkala, atau gunakan
  `mysqldump` dengan kredensial publik saat TCP Proxy aktif (matikan lagi setelah selesai).
- **Backup uploads**: volume hanya selamat selama project/volume tidak dihapus. Unduh salinan
  berkala dari menu volume Railway atau dari container (`railway ssh` bila tersedia) dan simpan
  di komputer/cloud storage.
- **Rahasia**: jangan menaruh `.env`, `APP_KEY`, password MySQL, atau `octa_cms.sql` di repo
  publik. File SQL lokal tetap diperlukan hanya untuk impor awal.
- **App debug**: pastikan `APP_DEBUG=false` di Railway. Jika error 500, lihat log deployment
  tanpa menyalakan debug di domain publik.

## 7. Masalah umum di Railway

| Gejala | Penyebab / solusi |
|---|---|
| Build gagal | Cek log **Deployments → Build Logs**. Pastikan repo memuat `Dockerfile`, `start.sh`, `docker/`, `public/uploads`. Dockerfile menjalankan composer & `filament:assets`; butuh akses internet saat build. |
| Deploy sukses tapi 500 | Database belum diimpor / `DB_*` salah / `APP_KEY` kosong. Cek log web, perbaiki variabel lalu Redeploy. |
| Website lama / halaman admin tanpa CSS | Aset Filament hilang? Dockerfile sudah menjalankan `php artisan filament:assets`; pastikan build tidak di-cache dari commit lama, klik **Redeploy** dengan opsi rebuild. |
| Login gagal / cookie tidak tersimpan | `APP_KEY` berubah, `APP_URL` belum `https://...`, atau `SESSION_SECURE_COOKIE=true` dibuka lewat HTTP. Pastikan membuka URL `https://` Railway. |
| Foto hilang setelah redeploy | Volume belum terpasang di `/var/www/html/public/uploads`. Tambahkan volume lalu redeploy; file bawaan image akan disalin ulang, tetapi unggahan baru sebelum volume ada tidak bisa dipulihkan otomatis. |
| Error upload foto besar | `docker/php.ini` sudah 64M/80M; pastikan container memakai image terbaru dan Apache tidak punya batas lain di hosting. |
| Domain belum bisa dibuka | Pastikan target port domain 8080 dan variabel `PORT=8080`; cek **Networking** service web. |
| CLI error `Your trial has expired. Please select a plan` | Akun Railway masih trial kedaluwarsa. Buka dashboard Railway → **Billing/Plans** → pilih paket (mis. Hobby) dan selesaikan pembayaran, lalu ulangi deploy. |
| `AH00534: apache2: Configuration error: More than one MPM loaded` | Runtime VM Railway kadang mengaktifkan lebih dari satu MPM. `start.sh` dan `Dockerfile` versi terbaru sudah menonaktifkan `mpm_event`/`mpm_worker` dan memaksa `mpm_prefork`; deploy ulang dari source terbaru (`railway up`). |
