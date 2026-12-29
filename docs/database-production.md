# Database Production (Tahap C)

Dokumen ini menjelaskan pilihan database production, konfigurasi koneksi,
keamanan, migrasi, dan langkah pindah dari database lokal/MySQL ke PostgreSQL
(atau sebaliknya). Semua kredensial di contoh hanya placeholder.

## 1. Prinsip

- **Production tidak boleh memakai SQLite.** Saat `APP_ENV=production`,
  `App\Support\ProductionConfig` memeriksa konfigurasi dan menolak
  `DB_CONNECTION=sqlite` (atau kosong) dengan pesan jelas.
- **Utamakan database permanen yang sudah berfungsi.** Bila pemilik sudah punya
  database MySQL/MariaDB permanen (mis. hosting/VPS), gunakan itu. Bila belum,
  siapkan PostgreSQL (Render atau penyedia lain).
- **Jangan memigrasikan data production tanpa persetujuan pemilik.** Dokumen ini
  hanya menyiapkan prosedur; eksekusi menunggu persetujuan.
- **Migrasi aman berulang.** Semua migrasi aplikasi memakai pemeriksaan
  `hasTable`/`hasColumn` atau operasi idempoten; `octa:migrate` mengunci proses
  agar dua instance tidak bermigrasi bersamaan.
- **Seeder tidak menimpa perubahan admin** dan tidak dijalankan otomatis saat deploy.

## 2. Driver yang didukung

| Driver | `DB_CONNECTION` | Ekstensi PHP di image | Catatan |
| --- | --- | --- | --- |
| PostgreSQL | `pgsql` | `pdo_pgsql` (+`libpq-dev`) | Disarankan untuk Render; mendukung `sslmode` |
| MySQL | `mysql` | `pdo_mysql` | Kompatibel dengan data lokal saat ini |
| MariaDB | `mariadb` | `pdo_mysql` | Di Laravel memakai driver `mariadb`; `mysql` juga bisa |
| SQLite | `sqlite` | `pdo_sqlite` | **Hanya lokal/tes**, ditolak di production |

Image Docker sudah memasang `pdo_pgsql` dan `pdo_mysql`.

## 3. Konfigurasi environment

### Opsi A — komponen terpisah

```dotenv
DB_CONNECTION=pgsql
DB_HOST=<host-database>
DB_PORT=5432
DB_DATABASE=<nama-database>
DB_USERNAME=<user-database>
DB_PASSWORD=<password-database>
DB_SSLMODE=require
```

MySQL/MariaDB:

```dotenv
DB_CONNECTION=mysql
DB_HOST=<host-database>
DB_PORT=3306
DB_DATABASE=<nama-database>
DB_USERNAME=<user-database>
DB_PASSWORD=<password-database>
# Opsional bila penyedia mewajibkan SSL dengan CA sendiri:
# MYSQL_ATTR_SSL_CA=/path/ke/ca.pem
```

### Opsi B — satu URL (`DB_URL`)

Didukung untuk PostgreSQL, MySQL, dan MariaDB. Contoh placeholder:

```dotenv
DB_CONNECTION=pgsql
DB_URL=postgresql://<user>:<password>@<host>:5432/<database>?sslmode=require
```

- Bila `DB_URL` diisi, komponen host/port/database/username/password diambil dari
  URL dan menimpa nilai `DB_*` terpisah.
- Skema `postgres://` dan `postgresql://` dikenali sebagai driver `pgsql`;
  `mysql://`/`mariadb://` dikenali sebagai MySQL/MariaDB.
- Parameter query seperti `sslmode=require` ikut terbaca sebagai opsi koneksi.
- Di Render, `render.yaml` mengisi `DB_URL` dari connection string database.

### Pemeriksaan konfigurasi production

`ProductionConfig::problems()` memeriksa:

- `APP_KEY` terisi, `APP_DEBUG=false`, `APP_URL` https bukan localhost.
- `DB_CONNECTION` bukan SQLite dan koneksi dikenali.
- Host, database, username, dan password terisi (langsung atau lewat `DB_URL`).
- `MEDIA_DISK` dikenal dan kredensial R2 lengkap (atau folder lokal bisa ditulis).
- `SESSION_DRIVER` bukan `array`.

Jalankan manual kapan saja:

```bash
php artisan octa:config-check
```

## 4. Tabel sesi & cache

Migration bawaan sudah membuat tabel `sessions`, `cache`, dan `cache_locks`
(dari `0001_01_01_*`). Untuk production gunakan:

```dotenv
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync
```

Dengan begitu sesi admin dan cache tetap ada setelah container restart/deploy
dan konsisten antar instance.

## 5. Menjalankan migrasi dengan aman

- Produksi/deploy: `start.sh` menjalankan `php artisan octa:migrate --force`.
- Manual (Render Shell / server):
  ```bash
  php artisan octa:migrate --force
  ```
- Perintah `octa:migrate` memakai kunci database:
  - PostgreSQL: `pg_try_advisory_lock` / `pg_advisory_unlock`.
  - MySQL/MariaDB: `GET_LOCK` / `RELEASE_LOCK`.
  - SQLite (lokal/tes): langsung `migrate`.
- Perintah ini **hanya migrasi**, tidak menjalankan seeder dan tidak menghapus data.
- Jangan pernah menjalankan `migrate:fresh`, `migrate:refresh`, atau `db:wipe`
  di production atau di database kerja `octa_cms`.

## 6. Kompatibilitas PostgreSQL

Perbaikan Tahap C:

- Migrasi data `2026_12_17_000016_normalize_rich_text_and_about_icons.php` dan
  `..._000017_rapikan_blok_portofolio.php` memperbarui kolom JSON dengan
  `cast(? as json)` saat driver `pgsql`, dan tetap memakai query builder untuk
  driver lain.
- Kolom JSON memakai tipe `json` bawaan Laravel (didukung PostgreSQL dan MySQL/MariaDB).
- Query builder dan `orderByRaw` yang dipakai aplikasi hanya memakai `case when`
  standar SQL, bukan fungsi khusus MySQL.
- Tipe data `longText`, `string`, `timestamp`, dan `foreignId` didukung kedua driver.
- Pencarian/urutan yang tidak membedakan huruf besar-kecil di MySQL dapat
  berbeda di PostgreSQL; perilaku utama aplikasi tidak bergantung pada hal itu.
- Tes: `tests/Feature/PostgresCompatibilityTest.php` (statis + integrasi opsional
  bila `pdo_pgsql` dan `PG_TEST_DB` tersedia; lihat bagian 9).

## 7. Migrasi data antar-database (rencana, belum dieksekusi)

> **Jangan jalankan di data production tanpa persetujuan pemilik.** Selalu
> backup lebih dulu (`docs/backup-restore.md`).

Urutan umum memindahkan data MySQL/MariaDB → PostgreSQL (atau sebaliknya):

1. **Bekukan perubahan** (maintenance) atau catat waktu mulai; minta admin tidak
   menyimpan konten selama proses.
2. **Backup database sumber** (`mysqldump` atau `pg_dump`) dan simpan di tempat
   aman di luar repository.
3. **Siapkan database tujuan kosong.**
4. **Jalankan skema** di database tujuan:
   ```bash
   php artisan octa:migrate --force
   ```
5. **Pindahkan data** per tabel dengan urutan aman terhadap foreign key
   (users → pages → page_sections → categories → posts → services → portfolios
   → portfolio_images → partners → people → person_placements → certificates →
   menu_items → settings → activity_logs; sesi/cache tidak perlu dipindahkan).
   Pilihan alat:
   - Ekspor per tabel ke CSV/JSON lalu impor (bisa memakai `pgloader` untuk
     PostgreSQL, atau skrip PHP/Artisan khusus yang dijalankan manual).
   - Atau dump SQL yang disesuaikan (tipe data & escaping berbeda antar driver).
6. **Jangan menyalin tabel `migrations`, `sessions`, `cache`, `cache_locks`,
   `jobs`** dari sumber; biarkan dibuat oleh aplikasi.
7. **Periksa hasil**: jumlah baris tiap tabel, contoh data JSON (page_sections,
   portfolios, settings), akun admin bisa login, unggahan media tampil.
8. Arahkan env (`DB_CONNECTION`, `DB_URL`/`DB_*`, `DB_SSLMODE`) ke database
   tujuan, lalu deploy/restart.
9. Simpan database lama sebagai cadangan sampai verifikasi selesai.

Untuk website baru yang belum punya data production, cukup jalankan
`octa:migrate`, lalu seeder manual yang diperlukan.

## 8. Verifikasi lingkungan lokal

- SQLite in-memory: `php artisan test --compact`.
- MariaDB lokal (database uji `octa_cms_test`): `vendor/bin/phpunit -c phpunit.mariadb.xml`.
- PostgreSQL: **sudah diuji** (29 Des 2026) di dalam Docker — container PHP 8.3.27
  dengan `pdo_pgsql` + `postgres:16`, database uji `octa_cms_test` (seluruh suite
  **349 tes, 1 dilewati**, 3.047 assertion; `PostgresCompatibilityTest` 3 tes lulus).
  PHP lokal di komputer pengembangan tidak punya `pdo_pgsql`, jadi tes integrasi
  PostgreSQL berjalan otomatis bila variabel berikut tersedia:

```powershell
$env:PG_TEST_DB = 'octa_cms_test'
$env:PG_TEST_HOST = '127.0.0.1'
$env:PG_TEST_PORT = '5432'
$env:PG_TEST_USER = '<user>'
$env:PG_TEST_PASSWORD = '<password>'
$env:PG_TEST_SSLMODE = 'prefer'
D:\tools\php83\php.exe artisan test --compact tests/Feature/PostgresCompatibilityTest.php
```

Tes integrasi menolak berjalan bila `PG_TEST_DB` tidak berakhiran `_test`, dan
tidak pernah menyentuh database kerja `octa_cms`.

## 9. Keterbatasan yang jujur

- PostgreSQL sudah diuji nyata di Docker (PostgreSQL 16 + PHP 8.3.27) dan seluruh
  suite lulus di driver `pgsql` (1 tes integrasi ditandai *skipped* hanya bila
  `PG_TEST_DB` tidak diisi).
- Kompatibilitas MariaDB/MySQL sudah diuji ulang setelah perubahan Tahap C.
- Yang **belum** diuji: koneksi ke database production Render (kredensial belum
  ada), dan pemindahan data production antar-driver (menunggu persetujuan).
- Rencana migrasi data production wajib disetujui pemilik sebelum dijalankan.
