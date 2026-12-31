# Panduan Pindah CMS dari Railway ke cPanel

Disiapkan 31 Desember 2026 untuk PT. Octa Tirta Investment.

> **Ringkas:** website utama tetap di GitHub Pages. Yang dipindah hanya **CMS + database + foto**
> dari Railway ke hosting cPanel. Setelah pindah, alamat sumber data di `website.js` diganti
> satu baris, lalu selesai.

---

## 1. Jadwal (penting)

| Tanggal | Yang terjadi |
|---|---|
| **17 Januari 2027** | Trial Railway berakhir. Layanan berhenti (website tetap tampil, tapi konten lama). |
| **± 16 Februari 2027** | Batas akhir: kalau belum ada paket aktif (Free/Hobby) atau belum pindah, volume (database + foto) bisa dihapus. |

Jadi: **pindah paling lambat awal Februari 2027**, lebih baik **sebelum 17 Januari** supaya tidak
ada jeda.

---

## 2. File yang sudah disiapkan (31 Des 2026)

| File | Isi |
|---|---|
| `octa-cms-app-2026-12-31.tar.gz` (15 MB) | Kode aplikasi + `vendor/` + aset admin + endpoint JSON website. **Tanpa** foto. |
| `octa-cms-uploads-2026-12-31.zip` (37 MB) | Folder `uploads/` (semua foto & berkas yang diunggah admin). |
| `railway-backup-2026-12-31/octa_cms_railway_2026-12-31.sql` | Dump database Railway per 31 Des 2026 (semua tabel & data). |

Kalau nanti ada perubahan data lagi di Railway sebelum pindah, minta dump baru (atau ekspor lewat
`railway ssh`) supaya database cPanel sama dengan yang terakhir.

---

## 3. Beli hosting (spesifikasi yang harus dipilih)

Saat order, pastikan:

- [ ] **PHP 8.3 atau lebih baru** (bisa dipilih di cPanel → MultiPHP Manager)
- [ ] Ekstensi: `intl`, `mbstring`, `pdo_mysql`, `fileinfo`, `gd`, `zip`, `openssl`, `curl`, `dom`, `xml`, `bcmath`, `exif`, `opcache`
- [ ] **MySQL/MariaDB** minimal 1 database, MariaDB 10.3+ / MySQL 8
- [ ] Disk minimal **3 GB** (sekarang aplikasi + foto ± 130 MB; 3 GB aman untuk beberapa tahun)
- [ ] **cPanel** + SSL gratis (AutoSSL) + **Terminal/SSH** (kalau ada; kalau tidak ada, pakai cara Cron di `octa-cms/docs/deploy.md` Bagian 7)
- [ ] Data center Indonesia (Jakarta) → lebih cepat
- [ ] Harga: paket "Starter" Rp 2.000–4.000/bulan (bayar tahunan) sudah cukup

Setelah aktif, catat: URL cPanel, username, password, nama database, nama user database.

---

## 4. Langkah pindah (urutan kerjanya)

Detail tiap langkah (foto menu cPanel) ada di `octa-cms/docs/deploy.md`. Ini ringkasan khusus
pindahan dari Railway:

### 4.1 Back-up
- [ ] Unduh salinan `public_html` lama (kalau ada).
- [ ] Pastikan file dari Bagian 2 sudah terunduh di komputer.

### 4.2 Atur PHP dan batas unggah
- [ ] cPanel → **MultiPHP Manager**: pilih PHP **8.3** untuk domain/subdomain.
- [ ] cPanel → **MultiPHP INI Editor**: `upload_max_filesize=64M`, `post_max_size=80M`,
      `max_execution_time=180`, `memory_limit=512M`.
- [ ] cPanel → **Select PHP Version / Extensions**: aktifkan ekstensi di Bagian 3.

### 4.3 Buat database
- [ ] cPanel → **MySQL Databases**: buat database (mis. `octacms`) dan user, lalu
      **Add User to Database → ALL PRIVILEGES**.
- [ ] Catat 4 nilai: host (`localhost`), nama database, user, password.

### 4.4 Impor database
- [ ] cPanel → **phpMyAdmin** → pilih database → tab **Import** →
      pilih `railway-backup-2026-12-31/octa_cms_railway_2026-12-31.sql` → **Go**.
- [ ] Cek: tabel `settings` 58 baris, `pages` 8, `partners` 12, `people` 8, `certificates` 4.

### 4.5 Unggah aplikasi
- [ ] Tentukan alamat CMS. Disarankan **`cms.octatirtainvestment.com`** (subdomain), supaya
      website utama di GitHub Pages tetap seperti sekarang.
- [ ] cPanel → **Domains / Subdomains** → buat `cms` dengan document root
      `/home/USER/octa-cms/public` (atau kosongkan dulu, lihat di bawah).
- [ ] cPanel → **File Manager** → masuk ke `/home/USER/` → **Upload**
      `octa-cms-app-2026-12-31.tar.gz` → klik kanan file → **Extract** → hasilnya folder
      `/home/USER/octa-cms/`.
- [ ] Upload `octa-cms-uploads-2026-12-31.zip` ke `/home/USER/octa-cms/public/` → **Extract** →
      hasilnya `/home/USER/octa-cms/public/uploads/`.
- [ ] Kalau document root **tidak bisa** diubah ke `octa-cms/public`, ikuti **Opsi B** di
      `octa-cms/docs/deploy.md` Bagian 6 (menaruh `.htaccess` di `public_html`).

### 4.6 Izin folder
- [ ] File Manager → klik kanan `storage` → **Change Permissions** → 775, centang *Recurse*.
- [ ] Ulangi untuk `bootstrap/cache` dan `public/uploads` → 775.

### 4.7 Buat `.env`
- [ ] File Manager → `/home/USER/octa-cms/` → **New File** → nama `.env` → **Edit**. Isi:

```
APP_NAME="CMS Octa Tirta"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://cms.octatirtainvestment.com

APP_LOCALE=id
APP_FALLBACK_LOCALE=en

LOG_CHANNEL=stack
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=localhost
DB_DATABASE=USER_octacms
DB_USERNAME=USER_admin
DB_PASSWORD=ISI_PASSWORD_DATABASE

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
SESSION_DOMAIN=null

CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
BROADCAST_CONNECTION=log

MAIL_MAILER=log
MAIL_FROM_ADDRESS="no-reply@octatirtainvestment.com"
MAIL_FROM_NAME="PT. OCTA TIRTA INVESTMENT"

# Media: simpan di public/uploads (jangan diisi kalau tidak perlu)
# MEDIA_DISK=uploads
```

### 4.8 Buat APP_KEY dan cache
- [ ] Buka **Terminal** di cPanel (kalau ada):
  ```
  cd ~/octa-cms
  php artisan key:generate --force
  php artisan optimize
  ```
- [ ] Kalau tidak ada Terminal: pakai **Cron Jobs** — lihat `octa-cms/docs/deploy.md` Bagian 7
      (satu perintah cron, tunggu 1 menit, lalu hapus cron-nya).

### 4.9 Uji dulu sebelum mengganti alamat
- [ ] Buka `https://cms.octatirtainvestment.com/up` → harus `{"status":"ok"}`.
- [ ] Buka `https://cms.octatirtainvestment.com/admin` → login dengan akun admin yang biasa
      dipakai (data akun ikut terimpor dari database).
- [ ] Coba tambah/ubah satu data, lalu cek halaman publiknya.
- [ ] Cek `https://cms.octatirtainvestment.com/api/public/people?lang=id` → harus berisi JSON data.

### 4.10 Ganti website utama ke CMS baru
- [ ] Di `Octatirtainvestment/website.js`, ganti:
      `https://octa-cms-production-fe2ac0ac.up.railway.app` → `https://cms.octatirtainvestment.com`
- [ ] Di `Octatirtainvestment/admin/index.html`, ganti alamat pengalihan yang sama.
- [ ] Commit + push ke GitHub → tunggu ±2 menit.
- [ ] Buka `https://octatirtainvestment.com` (Ctrl+F5) → data harus tampil sama seperti terakhir.

### 4.11 Setelah stabil
- [ ] Matikan layanan Railway (biar tidak kena tagihan) — setelah 1–2 minggu dicek aman.
- [ ] Matikan API lama `api.octatirtainvestment.com` (sudah tidak dipakai).
- [ ] Aktifkan **backup rutin** di cPanel (Backup → Download atau Backup Wizard).

---

## 5. Kalau ada masalah

| Gejala | Penyebab & tindakan |
|---|---|
| Halaman putih / 500 | Cek `storage/logs/laravel.log`. Paling sering: `.env` belum ada/salah, atau `APP_KEY` kosong. |
| "Whoops" / error saat login | Izin `storage` dan `bootstrap/cache` belum 775. |
| Gambar tidak tampil | Folder `public/uploads` belum diekstrak atau izinnya belum 775. |
| Data lama tidak berubah di website | Cache: tekan Ctrl+F5; pastikan `website.js` sudah menunjuk alamat baru. |
| Login selalu gagal | Database belum terimpor benar (tabel `users` harus ada 2 akun). |
| Upload foto gagal | Batas PHP: `upload_max_filesize=64M`, `post_max_size=80M`. |

Rollback: kalau ada masalah besar sebelum mengganti `website.js`, website utama tidak terpengaruh
sama sekali (masih membaca Railway). Kalau sudah diganti alamatnya, cukup kembalikan 1 baris
`website.js` ke alamat Railway dan push lagi.

---

## 6. Ringkasan jawaban singkat

- **Yang dipindah:** aplikasi CMS + database + foto.
- **Yang tetap:** website utama di GitHub Pages, domain di Cloudflare.
- **Waktu:** ±30–60 menit setelah hosting siap dan file terunduh.
- **Biaya:** paket Starter Rp 2.000–4.000/bulan.
- **Saat pindah beres:** Railway dihentikan → tidak ada tagihan lagi.
