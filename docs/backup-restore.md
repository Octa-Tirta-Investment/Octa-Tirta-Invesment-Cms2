# Backup & Restore (Tahap C)

Dokumen ini membahas pencadangan dan pemulihan database serta media CMS Octa
Tirta. Semua kredensial hanya placeholder. Simpan berkas backup **di luar
repository** dan di penyimpanan yang aman.

## 1. Apa yang perlu dicadangkan

| Komponen | Isi | Contoh cara |
| --- | --- | --- |
| Database | Seluruh tabel produksi (konten, pengaturan, pengguna, log) | `pg_dump` / `mysqldump` / fitur backup penyedia |
| Media | Berkas di bucket R2 atau folder `uploads`/Persistent Disk | sinkronisasi R2 / arsip zip folder |
| Konfigurasi rahasia | Daftar env produksi (termasuk `APP_KEY`, kredensial DB, R2) | simpan di password manager, bukan repo |
| Kode | Repository Git | GitHub/GitLab |

> **Penting:** `APP_KEY` dipakai untuk mengenkripsi cookie/sesi dan data
> terenkripsi. Simpan `APP_KEY` produksi di tempat aman; bila hilang, sesi lama
> tidak bisa dibaca (admin tinggal login ulang) dan nilai terenkripsi lain
> berisiko tidak terbaca.

## 2. Backup database

### PostgreSQL (Render / penyedia lain)

```bash
# Format SQL biasa
pg_dump --format=plain --no-owner --no-privileges \
  --file=octa_cms_$(date +%Y%m%d_%H%M).sql \
  "<postgresql://user:password@host:5432/octa_cms?sslmode=require>"

# Atau format custom (lebih baik untuk restore selektif)
pg_dump --format=custom --no-owner --no-privileges \
  --file=octa_cms_$(date +%Y%m%d_%H%M).dump "<connection-url>"
```

Di Render, connection string tersedia di Dashboard database (bagian
Connections/PSQL Command); bisa juga memakai fitur backup/PITR bila paket Anda
menyediakannya.

### MySQL / MariaDB

```bash
mysqldump --single-transaction --quick --routines --triggers \
  -h <host> -P 3306 -u <user> -p <nama_database> \
  > octa_cms_$(date +%Y%m%d_%H%M).sql
```

(Untuk MariaDB gunakan `mariadb-dump` bila tersedia.)

### Frekuensi yang disarankan

- Sebelum setiap deploy besar/migrasi data: **wajib** backup.
- Rutin: harian untuk database yang sering diubah admin (minimal mingguan),
  simpan beberapa versi (mis. 7 harian + 4 mingguan).
- Uji restore secara berkala di lingkungan uji, bukan langsung di production.

## 3. Restore database

### PostgreSQL

```bash
# Ke database kosong/tujuan
psql "<postgresql://user:password@host:5432/octa_cms_target?sslmode=require>" \
  -v ON_ERROR_STOP=1 -f octa_cms_20260101_1200.sql

# Atau dari format custom
pg_restore --clean --if-exists --no-owner --no-privileges \
  --dbname="<connection-url-tujuan>" octa_cms_20260101_1200.dump
```

### MySQL / MariaDB

```bash
mysql -h <host> -P 3306 -u <user> -p <nama_database> < octa_cms_20260101_1200.sql
```

Setelah restore:

1. Arahkan env aplikasi ke database hasil restore (bila berbeda).
2. Jalankan migrasi aman: `php artisan octa:migrate --force`.
3. Pastikan tabel sesi/cache ada; bila belum, migrasi bawaan akan membuatnya.
4. Uji login admin dan beberapa halaman publik.

> Jangan menjalankan `migrate:fresh`, `migrate:refresh`, atau `db:wipe` di
> production/database kerja. Untuk lingkungan uji, gunakan database terpisah
> berakhiran `_test`.

## 4. Backup media

### Cloudflare R2

- Gunakan rclone/SDK S3 dengan kredensial **read-only** untuk menyalin bucket
  ke penyimpanan lain (contoh placeholder perintah):

```bash
rclone sync r2:<nama-bucket> backup-lokal:octa-media-$(date +%Y%m%d)
```

- Atau aktifkan versioning/object lock bila tersedia di paket Anda, dan unduh
  daftar objek secara berkala.
- Berkas lama tidak dihapus otomatis oleh aplikasi; penghapusan hanya dilakukan
  manual oleh admin/operator.

### Render Persistent Disk / folder lokal

```bash
tar -czf octa_uploads_$(date +%Y%m%d_%H%M).tar.gz /var/www/html/public/uploads
```

(Atau zip folder `public/uploads` dari server/container.)

### Restore media

- R2: salin balik objek ke bucket (`rclone copy`/`sync`) dengan struktur path
  relatif yang sama (mis. `legacy/logo-white.png`, `posts/abc.png`). Path di
  database tidak berubah, jadi tidak perlu update data.
- Lokal/Persistent Disk: ekstrak arsip ke folder uploads yang dikonfigurasi
  (`UPLOADS_ROOT` atau `/var/www/html/public/uploads`), lalu pastikan izin tulis
  untuk user Apache (`www-data`).
- Alternatif migrasi ulang dari media lokal ke R2 memakai
  `php artisan octa:media-migrate` (lihat `docs/storage-r2.md`).

## 5. Skenario pemulihan bencana (ringkas)

1. Siapkan layanan/container baru dengan env yang sama (termasuk `APP_KEY`).
2. Restore database dari backup terakhir.
3. Restore media ke R2 atau Persistent Disk.
4. Jalankan `php artisan octa:config-check` lalu `php artisan octa:migrate --force`.
5. Verifikasi `/up`, beranda, login admin, unggah gambar, dan halaman kontak.
6. Simpan backup sebelum insiden tetap utuh sampai verifikasi selesai.

## 6. Keamanan

- Jangan commit file `.sql`, `.dump`, `.tar.gz`, atau `.env` ke repository.
- Batasi akses ke berkas backup (enkripsi saat disimpan/dikirim bila perlu).
- Hapus `ADMIN_PASSWORD` dari environment setelah akun admin dibuat.
- Saat membagikan log atau bertanya ke pihak lain, sensor kredensial di dalamnya.
