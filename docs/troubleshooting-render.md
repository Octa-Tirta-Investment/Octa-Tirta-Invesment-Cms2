# Troubleshooting Render (Tahap C)

Panduan gejala → penyebab → tindakan. Mulai selalu dari **Render Logs**
(service → Logs). Aplikasi menulis log PHP/Apache ke stdout/stderr
(`LOG_CHANNEL=stderr`, `error_log=/dev/stderr`) sehingga terbaca di Render.

## 1. Container berhenti saat start dengan pesan `Konfigurasi production belum lengkap/aman`

Itu disengaja: `start.sh` memanggil `php artisan octa:config-check` dan gagal
cepat dengan daftar masalah. Perbaiki env di Dashboard Render lalu deploy ulang.

| Pesan | Tindakan |
| --- | --- |
| `APP_KEY belum diisi` | Jalankan `php artisan key:generate --show` secara lokal, salin hasilnya ke env `APP_KEY` (atau pakai `generateValue: true` di Render). |
| `APP_DEBUG harus false` | Set `APP_DEBUG=false`. |
| `APP_URL harus berisi alamat publik HTTPS` | Isi `APP_URL=https://domain-anda.com` atau `https://<service>.onrender.com` (bukan localhost/http). |
| `DB_CONNECTION masih SQLite` | Set `DB_CONNECTION=pgsql` (atau `mysql`/`mariadb`) dan isi `DB_URL`/`DB_*`. Production tidak boleh SQLite. |
| `DB_HOST ... belum diisi` | Lengkapi `DB_URL` atau `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`. |
| `MEDIA_DISK ... tidak dikenal` | Gunakan `r2` atau `uploads`. |
| `MEDIA_DISK=r2 tetapi R2_... belum diisi` | Lengkapi `R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`, `R2_BUCKET`, `R2_ENDPOINT`, `R2_PUBLIC_URL`. |
| `Folder media ... tidak bisa ditulis` | Perbaiki `UPLOADS_ROOT`/mount Persistent Disk dan izin tulis `www-data`. |
| `SESSION_DRIVER tidak boleh "array"` | Gunakan `SESSION_DRIVER=database`. |

Uji konfigurasi tanpa menyalakan Apache (mis. di Render Shell):

```bash
php artisan octa:config-check
```

## 2. Gagal konek database / SSL

- PostgreSQL: pastikan `DB_CONNECTION=pgsql`, `DB_URL`/`DB_*` benar, dan
  `DB_SSLMODE=require` untuk database yang mewajibkan SSL. Connection string
  Render biasanya sudah berisi `?sslmode=require`.
- MySQL/MariaDB eksternal dengan CA sendiri: set `MYSQL_ATTR_SSL_CA` ke path
  sertifikat yang ada di container (atau gunakan mode SSL yang didukung).
- Pastikan database menerima koneksi dari IP publik Render (whitelist firewall
  penyedia database bila perlu).
- Database Render paket gratis dapat kedaluwarsa/dihapus sesuai kebijakan
  Render; bila koneksi tiba-tiba gagal, periksa status database di Dashboard.
- Periksa juga pesan `DB_URL tidak bisa dibaca` bila format URL salah.

## 3. Migrasi gagal atau menunggu kunci

- `octa:migrate` menunggu maksimal 120 detik untuk kunci database
  (`pg_try_advisory_lock` / `GET_LOCK`). Bila muncul pesan kunci gagal, kemungkinan
  instance lain sedang bermigrasi; tunggu lalu deploy/restart ulang.
- Migrasi gagal karena data lama tidak sesuai: baca pesan error di log, backup
  dulu database, perbaiki data, jangan memakai `migrate:fresh`.
- Seeder tidak dijalankan otomatis; website baru yang kosong perlu seeder manual
  (`SettingSeeder`, `PageSeeder`, dst.) lewat Render Shell.

## 4. Error 500 di halaman/aplikasi

1. Buka Render Logs, cari stack trace terbaru.
2. Pastikan `APP_KEY` sama dengan saat data/sesi dibuat.
3. Pastikan `storage/` dan `bootstrap/cache/` bisa ditulis (biasanya sudah diatur
   `start.sh`).
4. Bila `config:cache`/`route:cache`/`view:cache` gagal saat start, pesan
   errornya ada di log sebelum Apache berjalan. Perbaiki konfigurasi/route/view
   yang rusak, lalu deploy ulang.
5. Di production `APP_DEBUG=false` sehingga detail error hanya ada di log, bukan
   di halaman. Jangan menyalakan `APP_DEBUG=true` di production.

## 5. Error 419 (Page Expired) atau admin ter-logout sendiri

- Pastikan `SESSION_DRIVER=database` dan tabel `sessions` ada (dibuat migrasi).
- Pastikan `APP_URL` memakai domain HTTPS yang sama dengan yang dibuka admin.
- Set `TRUSTED_PROXIES=*` (atau daftar proxy Render) agar skema HTTPS dan host
  benar di balik reverse proxy.
- Set `SESSION_SECURE_COOKIE=true` karena situs hanya diakses HTTPS.
- Bila memakai domain kustom + domain `onrender.com` bergantian, cookie domain
  bisa bentrok; pilih satu domain tetap.

## 6. Error 422 saat unggah gambar/video atau form gagal simpan

- 422 dari Livewire sering berarti validasi gagal (ukuran/tipe berkas tidak
  diizinkan) atau unggahan melebihi batas PHP. Pesan validasi dalam bahasa
  Indonesia muncul di form; periksa juga `storage/logs`/Render Logs.
- Image Docker memakai `docker/php.ini` dengan `upload_max_filesize=64M` dan
  `post_max_size=80M`. Batas ukuran per jenis berkas diatur form CMS (mis. video
  hero maksimal 20 MB); naikkan bila perlu di kode form dan `docker/php.ini`.
- Pastikan disk sementara Livewire (`storage/app/private/livewire-tmp`) bisa
  ditulis; `start.sh` membuat dan memberi izin folder ini.
- Pastikan `MEDIA_DISK`/kredensial R2 benar. Bila R2 salah, penyimpanan gagal
  dan muncul error di log (bukan 422).

## 7. Mixed content / aset atau gambar memakai http

- `APP_URL` harus `https://...`; aplikasi memaksa skema https di production.
- `R2_PUBLIC_URL` harus `https://...`.
- `TRUSTED_PROXIES` harus benar agar Laravel tahu request asli HTTPS.
- Kosongkan cache config lama dengan deploy ulang (start.sh menjalankan
  `optimize:clear` lalu `config:cache`).

## 8. Gambar/media 404 atau tidak tampil setelah pindah ke R2

- Pastikan berkas lama sudah disalin: `php artisan octa:media-migrate --dry-run`
  lalu `php artisan octa:media-migrate` (manual, tidak otomatis saat deploy).
- Periksa `R2_PUBLIC_URL` bisa diakses publik (r2.dev atau custom domain aktif),
  dan objek memiliki izin baca publik.
- Cek CORS R2 bila media diambil lintas domain (`docs/storage-r2.md`).
- Bila berkas benar-benar hilang, aplikasi memakai gambar pengganti
  `images/media-placeholder.svg`; unggah ulang atau salin berkas dari backup.
- Jangan menghapus `public/uploads` sebelum migrasi dan tampilan diverifikasi.

## 9. Health check `/up` gagal / service terus restart

- `/up` mengembalikan 200 bila aplikasi bisa boot. Bila gagal, biasanya
  konfigurasi production belum lengkap (lihat bagian 1) atau database tidak bisa
  dihubungi saat boot.
- Pastikan `healthCheckPath: /up` di Render dan `PORT` tidak di-hardcode di
  tempat lain; `start.sh` membaca `PORT` dari Render.
- Periksa log Apache/PHP di Render Logs.

## 10. Build Docker gagal

- `npm ci`: pastikan `package-lock.json` sinkron dengan `package.json`.
- `composer install`: pastikan `composer.json`/`composer.lock` sinkron
  (dependency baru `league/flysystem-aws-s3-v3` sudah ada di lock).
- `filament:assets`/`npm run build` membutuhkan aset sumber; jangan
  menambahkan `public/build` atau `vendor` ke `.dockerignore` bila dibutuhkan
  tahap build (saat ini hanya `vendor`, `node_modules`, `public/build` dari
  konteks yang diabaikan lalu dibangun ulang di dalam image).
- Bila build kehabisan memori saat Vite/Tailwind, naikkan paket instance Render.

## 11. Log dan diagnosa cepat

```bash
# Di Render Shell / container
php artisan octa:config-check
php artisan about
php artisan migrate:status
php artisan octa:media-migrate --dry-run
curl -I http://127.0.0.1:${PORT:-8080}/up
```

Jangan pernah menempelkan kredensial asli (DB, R2, APP_KEY) ke tiket/log publik.
