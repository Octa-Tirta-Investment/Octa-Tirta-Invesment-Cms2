# Penyimpanan Media: Cloudflare R2 & Alternatif Lokal (Tahap C)

Semua unggahan admin (gambar, video hero, audio, lampiran artikel) dan URL
media memakai satu pintu: `App\Support\Media` dan `config/media.php`.

## 1. Memilih penyimpanan lewat environment

```dotenv
# Lokal / Render Persistent Disk (default pengembangan)
MEDIA_DISK=uploads

# Cloudflare R2 (disarankan untuk production)
MEDIA_DISK=r2
R2_ACCESS_KEY_ID=<placeholder>
R2_SECRET_ACCESS_KEY=<placeholder>
R2_BUCKET=<placeholder>
R2_ENDPOINT=https://<account-id>.r2.cloudflarestorage.com
R2_PUBLIC_URL=https://media.domain-anda.com
R2_REGION=auto
R2_USE_PATH_STYLE_ENDPOINT=true
```

- `config/media.php` → `disk` (dari `MEDIA_DISK`, default `uploads`).
- `filesystems.disks.r2` (driver `s3`, `league/flysystem-aws-s3-v3`).
- `filesystems.disks.uploads` → folder `public/uploads` atau `UPLOADS_ROOT`.
- `filament.default_filesystem_disk` mengikuti `MEDIA_DISK`.
- Disk sementara Livewire tetap `local` (`LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK`),
  sehingga pratinjau unggahan admin bekerja dulu di storage sementara; berkas
  final dipindahkan ke disk media aktif saat form disimpan.
- **Kredensial R2 hanya dibaca di server** (config Laravel) dan tidak pernah
  dikirim ke HTML/JavaScript frontend. URL publik media hanya memakai
  `R2_PUBLIC_URL`.

## 2. Menyiapkan Cloudflare R2

1. Buat bucket di Cloudflare Dashboard → R2 (mis. `octa-media`).
2. Buat **API Token R2** dengan izin Object Read & Write untuk bucket tersebut.
   Simpan `Access Key ID` dan `Secret Access Key` hanya di environment server.
3. Endpoint S3: `https://<account-id>.r2.cloudflarestorage.com`.
4. Aktifkan akses publik bucket:
   - **R2.dev subdomain** (cepat untuk uji coba): `https://pub-xxxx.r2.dev`.
   - **Custom domain** (disarankan production, mis. `media.domain-anda.com`).
     Hubungkan domain di tab Settings bucket lalu tambahkan DNS CNAME di
     Cloudflare.
5. Isi `R2_PUBLIC_URL` dengan URL publik tadi (harus `https://`).
6. Isi semua environment R2, set `MEDIA_DISK=r2`, deploy ulang.
7. Bila ada yang kurang, container production sengaja gagal start dengan pesan
   seperti `MEDIA_DISK=r2 tetapi R2_BUCKET belum diisi`.

## 3. CORS R2

- Unggahan dari admin **melewati server Laravel** (Livewire → server → R2),
  sehingga browser tidak membutuhkan kredensial R2 dan tidak ada preflight wajib
  untuk unggah biasa.
- Atur CORS bucket bila media akan diambil lintas domain oleh skrip/kanvas
  (mis. pengolahan gambar di browser) atau untuk memastikan header cache aman.
  Contoh aturan CORS (ganti domain dengan domain situs Anda):

```json
[
  {
    "AllowedOrigins": ["https://domain-anda.com"],
    "AllowedMethods": ["GET", "HEAD"],
    "AllowedHeaders": ["Range"],
    "ExposeHeaders": ["Content-Length", "Content-Type", "ETag"],
    "MaxAgeSeconds": 3600
  }
]
```

- Untuk pengujian lokal boleh menambah `http://localhost:8000` di
  `AllowedOrigins`, tetapi jangan memakai `*` untuk production bila tidak perlu.
- Jangan menaruh `Access Key ID`/`Secret Access Key` di konfigurasi CORS atau JS.

## 4. Cara URL media dibentuk

- Path di database selalu relatif, mis. `legacy/logo-white.png`,
  `posts/abc.png`, `hero-video/xyz.mp4`.
- `Media::url($path)`:
  - disk lokal → `asset('uploads/'.$path)` (format lama dipertahankan);
  - disk R2 → `Storage::disk('r2')->url($path)` memakai `R2_PUBLIC_URL`
    (mis. `https://media.domain-anda.com/posts/abc.png`).
  - URL absolut (`https://...`) dikembalikan apa adanya; path yang tidak valid
    atau kosong memakai fallback.
- Path lama yang diawali `/uploads/` atau `uploads/` dinormalisasi otomatis.
- `Media::urlOrPlaceholder()` dan `Media::url(..., checkExists: true)` mengembalikan
  `public/images/media-placeholder.svg` bila berkas tidak ditemukan.
- `PostContent::render()` menulis ulang tautan `/uploads/...` di isi artikel ke
  URL disk aktif **hanya saat disk non-lokal**; saat disk lokal HTML lama
  dibiarkan persis seperti semula (kompatibilitas data lama).
- Layout publik juga memasang fallback `onerror` ke gambar pengganti untuk
  gambar yang gagal dimuat.
- Berkas lama tidak pernah dihapus otomatis oleh aplikasi.

## 5. Menggunakan kembali media lama (kompatibilitas)

- Saat `MEDIA_DISK=uploads`, media lama di `public/uploads/...` tetap tampil
  tanpa perubahan apa pun.
- Saat pindah ke `MEDIA_DISK=r2`, data di database tidak perlu diubah; cukup
  salin berkas lama ke R2 dengan perintah di bagian 6, lalu `R2_PUBLIC_URL`
  otomatis dipakai untuk semua path relatif dan tautan `/uploads/...` di artikel.
- Folder `public/uploads` tetap ikut di image sebagai sumber media lama dan
  cadangan; jangan menghapusnya sebelum migrasi diverifikasi.

## 6. Perintah migrasi media lama ke R2

Perintah **tidak dijalankan otomatis saat deploy**. Jalankan manual setelah
`MEDIA_DISK=r2` dan kredensial R2 berfungsi (mis. lewat Render Shell):

```bash
# 1) Lihat rencana tanpa menyalin apa pun
php artisan octa:media-migrate --dry-run

# 2) Salin dengan verifikasi
php artisan octa:media-migrate

# Opsi tambahan
php artisan octa:media-migrate --source=uploads --disk=r2
php artisan octa:media-migrate --force   # timpa berkas tujuan yang isinya BERBEDA
```

Perilaku aman:

- Sumber default disk `uploads` (media lokal/legacy); tujuan default disk media
  aktif (`MEDIA_DISK`). Menolak bila tujuan masih penyimpanan lokal atau sama
  dengan sumber.
- **Tidak menghapus berkas sumber** sama sekali.
- Berkas yang sudah ada di tujuan dengan ukuran + MD5 sama **dilewati**
  (idempoten; aman dijalankan berulang).
- Berkas tujuan dengan isi berbeda dianggap **konflik** dan tidak ditimpa kecuali
  memakai `--force` secara eksplisit.
- Setiap salinan diverifikasi: berkas ada di tujuan, ukuran sama, dan MD5 sama.
- Laporan per berkas (`[OK]`, `[SAMA]`, `[KONFLIK]`, `[GAGAL]`) dan ringkasan
  akhir (`Disalin/ditimpa`, `sudah sama (dilewati)`, `konflik`, `gagal`).
- Exit code gagal bila ada berkas gagal, sehingga bisa dipantau.
- `--dry-run` menampilkan rencana `[SALIN]`/`[TIMPA]` tanpa menyalin apa pun.

Setelah migrasi berhasil dan website diverifikasi, folder lokal boleh diarsipkan
(disarankan tetap disimpan sebagai cadangan; aplikasi tidak menghapusnya).

## 7. Alternatif: Render Persistent Disk / lokal

- Set `MEDIA_DISK=uploads`.
- Di Render, mount Persistent Disk ke `/var/www/html/public/uploads` (atau
  folder lain dan set `UPLOADS_ROOT` ke folder tersebut).
- `start.sh` menyalin media bawaan image ke folder kosong tanpa menimpa berkas
  yang sudah ada, dan menambahkan Alias Apache `/uploads` bila `UPLOADS_ROOT`
  berada di luar `public/uploads`.
- Disk lokal hanya cocok untuk **satu instance**; jangan scaling horizontal.
- Backup folder ini secara berkala (`docs/backup-restore.md`).

## 8. Izin dan keamanan berkas

- Eksekusi PHP di folder `uploads` diblokir di konfigurasi Apache (hanya berkas
  statis yang dilayani).
- `start.sh` memastikan `storage`, `bootstrap/cache`, dan folder uploads bisa
  ditulis proses Apache.
- Jangan menaruh `.env` atau kredensial di dalam folder yang dilayani publik.

## 9. Yang belum diuji

- Unggah/unduh nyata ke bucket R2 dan CORS nyata belum diuji karena kredensial
  R2 tidak tersedia. Pengujian lokal memakai `Storage::fake('r2')` untuk
  memastikan berkas masuk ke disk `r2` (bukan `uploads`), URL memakai
  `R2_PUBLIC_URL`, dan kredensial tidak bocor ke URL.
