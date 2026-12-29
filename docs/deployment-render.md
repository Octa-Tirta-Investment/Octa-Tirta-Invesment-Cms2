# Deployment CMS Octa Tirta ke Render (Tahap C)

Dokumen ini menjelaskan cara men-deploy CMS Octa Tirta (Laravel 13 + Filament 5)
ke Render memakai Docker. Semua nilai rahasia di dokumen ini hanya **placeholder**;
jangan pernah menaruh kredensial asli di repository.

> Status: konfigurasi Docker/Render sudah disiapkan dan diuji lokal, termasuk
> `docker build -t octa-cms .` dan menjalankan container produksi (Apache di
> `$PORT`, `/up` 200, migrasi + cache berhasil) terhadap MariaDB 10.11 dan
> PostgreSQL 16. Deploy nyata ke Render **belum diuji** karena akun Render dan
> kredensial R2 belum tersedia. Lihat bagian "Yang belum diuji".

## 1. Ringkasan arsitektur

- **Satu layanan web Docker** (`Dockerfile`) berisi Apache + PHP 8.3 (`mod_php`),
  document root `/var/www/html/public`, aset Vite sudah dibangun di dalam image,
  aset Filament dipublikasikan saat build, dan `start.sh` sebagai entrypoint.
- **Database permanen**: PostgreSQL (disarankan, tersedia di Render) atau
  MySQL/MariaDB yang sudah ada. SQLite **ditolak** saat `APP_ENV=production`.
- **Media permanen**: Cloudflare R2 lewat `MEDIA_DISK=r2`. Alternatif: Render
  Persistent Disk dengan `MEDIA_DISK=uploads` (hanya untuk satu instance).
- **Sesi & cache**: disimpan di database (`SESSION_DRIVER=database`,
  `CACHE_STORE=database`) agar admin tetap login setelah restart/deploy.
- **HTTPS**: diakhiri di reverse proxy Render; aplikasi memercayai header
  `X-Forwarded-*` lewat `TRUSTED_PROXIES` dan memaksa skema `https`.
- **Health check**: `GET /up` (bawaan Laravel).
- **Migrasi**: `start.sh` menjalankan `php artisan octa:migrate --force` yang
  memakai kunci database (advisory lock PostgreSQL / `GET_LOCK` MariaDB-MySQL)
  sehingga aman bila dua instance start bersamaan.
- **Seeder tidak dijalankan otomatis saat deploy**, sehingga data yang diubah
  admin tidak pernah ditimpa.

## 2. Prasyarat

1. Repository GitHub/GitLab berisi proyek ini (branch `main`).
2. Akun Render (https://render.com). Paket gratis boleh untuk uji coba, tetapi
   database PostgreSQL gratis Render memiliki masa berlaku/kuota terbatas dan
   **tidak disarankan untuk data produksi jangka panjang**. Untuk produksi,
   gunakan database permanen berbayar atau database eksternal, atau database
   MySQL/MariaDB permanen yang sudah ada.
3. Bucket Cloudflare R2 + API token (lihat `docs/storage-r2.md`).
4. Domain (opsional) bila ingin memakai alamat kustom.

## 3. Environment variable

Isi lewat Dashboard Render → service → **Environment**. Nilai di bawah hanya
contoh; ganti dengan milik Anda. Jangan menulis kredensial asli ke repo.

### Wajib

| Variabel | Contoh / keterangan |
| --- | --- |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` (wajib; `true` ditolak saat production) |
| `APP_KEY` | `base64:...` — buat dengan `php artisan key:generate --show`; di `render.yaml` dibuat otomatis (`generateValue: true`) |
| `APP_URL` | `https://domain-anda.com` atau `https://<nama-service>.onrender.com`. Bila kosong, dipakai `RENDER_EXTERNAL_URL` (https) |
| `LOG_CHANNEL` | `stderr` agar log terbaca di Render Logs |
| `DB_CONNECTION` | `pgsql` (PostgreSQL) atau `mysql`/`mariadb` |
| `DB_URL` **atau** `DB_HOST`,`DB_PORT`,`DB_DATABASE`,`DB_USERNAME`,`DB_PASSWORD` | `DB_URL` contoh: `postgresql://user:password@host:5432/octa_cms?sslmode=require`. Bila `DB_URL` diisi, bagian host/database/user/password diambil dari URL |
| `DB_SSLMODE` | `require` untuk PostgreSQL Render/eksternal (opsional; default `prefer`) |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` (karena situs diakses lewat HTTPS) |
| `CACHE_STORE` | `database` |
| `TRUSTED_PROXIES` | `*` di Render (atau daftar IP/CIDR dipisah koma bila proxy punya alamat tetap; kosong = tidak memercayai proxy) |
| `MEDIA_DISK` | `r2` untuk Cloudflare R2, atau `uploads` untuk lokal/Persistent Disk |
| `R2_ACCESS_KEY_ID` | placeholder — API token R2 (rahasia, `sync: false`) |
| `R2_SECRET_ACCESS_KEY` | placeholder — secret API token R2 (rahasia) |
| `R2_BUCKET` | placeholder — nama bucket |
| `R2_ENDPOINT` | `https://<account-id>.r2.cloudflarestorage.com` |
| `R2_PUBLIC_URL` | `https://media.domain-anda.com` atau `https://pub-xxxx.r2.dev` (wajib https) |
| `R2_REGION` | `auto` |
| `R2_USE_PATH_STYLE_ENDPOINT` | `true` |

### Opsional

| Variabel | Keterangan |
| --- | --- |
| `QUEUE_CONNECTION` | `sync` (default; tidak ada worker terpisah yang dibutuhkan) |
| `LOG_LEVEL` | `info` |
| `MAIL_MAILER` dan `MAIL_*` | isi SMTP bila fitur email dipakai; default `log` |
| `UPLOADS_ROOT` | hanya untuk `MEDIA_DISK=uploads` di luar `public/uploads` |
| `LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK` | default `local` (pratinjau sementara; berkas final dipindah ke `MEDIA_DISK`) |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | hanya untuk seeder Super Admin yang dijalankan manual |
| `MYSQL_ATTR_SSL_CA` | path sertifikat CA bila MySQL/MariaDB eksternal mewajibkan SSL dan tidak memakai `DB_URL` |

`render.yaml` di root proyek sudah memuat daftar env di atas. Nilai `sync: false`
tidak disimpan di repo dan harus diisi manual di Dashboard Render.

## 4. Deploy lewat Blueprint (`render.yaml`)

1. Push repository ke GitHub/GitLab.
2. Di Render: **New → Blueprint**, pilih repository, Render membaca `render.yaml`.
3. Isi variabel bertanda `sync: false` (`R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`,
   `R2_BUCKET`, `R2_ENDPOINT`, `R2_PUBLIC_URL`, `APP_URL` bila perlu domain kustom).
4. Pastikan database PostgreSQL dari blueprint (atau database eksternal Anda) siap.
   Bila memakai database eksternal/MySQL, ubah env `DB_CONNECTION`/`DB_URL` di
   Dashboard lalu hapus/abaikan resource `databases` di blueprint.
5. Deploy. Perhatikan log build dan log runtime.

> Catatan `render.yaml`: resource database memakai `plan: free` hanya sebagai
> contoh agar tidak membuat layanan berbayar otomatis. Untuk produksi permanen,
> ganti ke database permanen (atau hapus resource tersebut dan isi env database
> sendiri). Media R2 tidak dibuat oleh Render dan harus disiapkan manual.

## 5. Deploy manual (tanpa Blueprint)

1. **New → Web Service** → hubungkan repository → Runtime **Docker**.
2. Dockerfile path `./Dockerfile`, context `.`.
3. Health check path `/up`.
4. Isi Environment Variables seperti bagian 3.
5. Deploy. Render mengisi `PORT` otomatis; `start.sh` dan Apache mendengarkan
   `0.0.0.0:$PORT`.

## 6. Apa yang dilakukan `start.sh` saat container start

1. Menyiapkan folder `storage`, `bootstrap/cache`, dan folder media lokal
   (menyalin media bawaan image ke folder disk bila kosong, tanpa menimpa berkas
   yang sudah ada).
2. Menjalankan `php artisan octa:config-check`. Bila ada konfigurasi production
   yang belum lengkap/aman, container **gagal dengan pesan jelas** dan proses
   berhenti (tidak ada fallback diam-diam ke SQLite atau disk sementara).
3. Membuat `storage:link` bila belum ada.
4. Menjalankan migrasi aman multi-instance: `php artisan octa:migrate --force`.
   Tidak menjalankan seeder.
5. Membersihkan cache lama lalu `config:cache`, `route:cache`, `view:cache`.
6. Menyesuaikan Apache ke `$PORT` dan menjalankan `apache2-foreground` (log ke
   stdout/stderr sehingga terbaca di Render Logs).

Bila `octa:config-check` gagal, pesan di log menyebut variabel yang kurang,
misalnya `APP_KEY belum diisi`, `DB_CONNECTION masih SQLite`, atau
`MEDIA_DISK=r2 tetapi R2_BUCKET belum diisi`.

## 7. Setelah deploy pertama: membuat akun admin & mengisi konten

Seeder konten **tidak** dijalankan otomatis. Untuk website baru yang kosong:

1. Buka Render Shell (atau jalankan one-off job) dan eksekusi seeder yang
   diperlukan secara manual, misalnya:
   - `php artisan db:seed --class=SettingSeeder --force`
   - `php artisan db:seed --class=PageSeeder --force`
   - seeder lain yang dibutuhkan (`MenuItemSeeder`, konten awal, dst.)
2. Buat Super Admin pertama:
   - isi `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di environment, lalu
     `php artisan db:seed --class=SuperAdminSeeder --force`.
   - Atau buat lewat perintah/tinker sesuai kebutuhan, lalu hapus `ADMIN_PASSWORD`
     dari environment setelah selesai.
3. Semua seeder memakai `firstOrCreate`/cek-keberadaan sehingga **tidak menimpa
   data yang sudah diubah admin**.
4. Untuk mengisi media lama ke R2, lihat `docs/storage-r2.md` bagian migrasi
   media (jalankan manual, tidak otomatis saat deploy).

## 8. HTTPS, domain kustom, dan trusted proxy

- Render menyediakan HTTPS otomatis untuk domain `*.onrender.com` dan domain
  kustom yang sudah diverifikasi.
- Isi `TRUSTED_PROXIES=*` (default di `render.yaml`) agar `X-Forwarded-Proto`
  dan IP klien terbaca. Bila proxy Anda punya rentang IP tetap, isi daftar IP/CIDR
  dipisah koma, jangan `*`.
- `APP_URL` harus `https://...`; URL yang dihasilkan aplikasi dipaksa `https`
  saat `APP_ENV=production`.
- Jangan mengarahkan trafik publik langsung ke container tanpa proxy HTTPS.

## 9. Alternatif media: Render Persistent Disk

Bila belum memakai R2:

1. Buat Persistent Disk di Render dan mount ke `/var/www/html/public/uploads`
   (atau folder lain lalu set `UPLOADS_ROOT` ke folder itu).
2. Set `MEDIA_DISK=uploads`.
3. Persistent Disk hanya bisa dipasang ke satu instance; jangan scaling ke
   beberapa instance bila memakai disk lokal.
4. Backup disk tetap tanggung jawab Anda (lihat `docs/backup-restore.md`).

## 10. Verifikasi setelah deploy

- `https://domain-anda/up` mengembalikan HTTP 200.
- Beranda tampil dan aset CSS/JS termuat (tidak ada mixed content).
- Login admin `/admin` berhasil dan tetap login setelah reload.
- Unggah gambar kecil di admin → berkas masuk ke R2 (atau disk lokal) dan URL di
  halaman publik memakai `R2_PUBLIC_URL` bila `MEDIA_DISK=r2`.
- Ubah konten di admin → simpan → refresh halaman publik → perubahan langsung
  tampil.
- Halaman `/hubungi-kami` menampilkan peta/tombol lokasi dan ikon media sosial
  hanya untuk data yang diisi dan valid.
- Log Render tidak menampilkan error 500/419/422 berulang.

## 11. Update / rollback

- Update: push ke branch yang terhubung; Render build ulang image dan
  menjalankan `start.sh` lagi (migrasi idempoten).
- Rollback: deploy ulang commit sebelumnya lewat Dashboard Render. Perhatikan
  migrasi yang sudah berjalan; migrasi data Tahap C bersifat satu arah
  (`down()` sengaja tidak menghapus data).
- Jangan menjalankan `migrate:fresh`, `migrate:refresh`, atau `db:wipe` di
  production.

## 12. Yang belum diuji di lingkungan pengembangan

- Deploy nyata ke Render, koneksi PostgreSQL Render, dan upload nyata ke R2:
  kredensial/akun tidak tersedia.
- Verifikasi yang **sudah** dijalankan (29 Des 2026, Docker Desktop):
  `docker build -t octa-cms .` berhasil; container produksi dinyalakan dengan
  MariaDB 10.11 + `MEDIA_DISK=uploads`, `octa:config-check` lolos, semua migrasi
  berjalan, `config:cache`/`route:cache`/`view:cache` sukses, Apache mendengarkan
  `$PORT`, `/up` → 200, `/` → 200 setelah `db:seed` manual, `/admin` → 302;
  seluruh tes lulus di SQLite in-memory, MariaDB 10.11, dan PostgreSQL 16.
  Lihat `docs/progress.md` butir 27.
