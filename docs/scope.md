# Scope: CMS Website PT. Octa Tirta Investment

## 1. Termasuk dalam Pekerjaan
- Migrasi website statis ke Laravel 13 tanpa mengubah desain publik.
- Panel admin Filament 5 berbahasa Indonesia di `/admin`.
- Modul: Dashboard, Mitra, Orang (Manajemen, Tim Ahli, Bersertifikat), Sertifikat, Artikel & Blog, Kategori, Layanan, Portofolio, Halaman, Menu, Pengaturan, Pengguna, Sampah, Log.
- Halaman publik baru: daftar artikel/blog, detail artikel, detail portofolio.
- Konten dwibahasa ID/EN.
- Pemindahan seluruh teks, gambar, video, dan audio lama ke database (seeder).
- Redirect 301 dari URL `.html` lama.
- Panduan deploy ke cPanel dan panduan pemakaian admin.

## 2. Tidak Termasuk
- Desain ulang (redesign) website publik.
- Form kontak, komentar, newsletter, live chat.
- Toko online, penawaran harga, pembayaran.
- Login untuk pengunjung atau klien.
- Terjemahan otomatis.
- Aplikasi mobile.
- Page builder bebas (drag elemen sesuka hati). Admin hanya memakai jenis blok yang desainnya sudah ditentukan.
- Pembelian/perpanjangan hosting dan domain.
- Penulisan konten atau pengambilan foto baru.

## 3. Tahapan
| Tahap | Isi | Hasil yang bisa dicek |
|---|---|---|
| 0. Audit | Baca source lama | `docs/audit-legacy.md` |
| 1. Fondasi | Laravel, Filament, login, peran | Bisa masuk `/admin` |
| 2. Data | Migrasi, model, seeder dari website lama | Data awal terisi |
| 3. Publik | Halaman Blade dari database, ID/EN, redirect | Tampilan sama dengan website lama |
| 4. Mitra & Orang | Mitra, manajemen, tim ahli, sertifikat | Tambah dan urutkan berfungsi |
| 5. Artikel & Blog | CRUD, daftar, detail | Artikel bisa terbit |
| 6. Konten lain | Halaman, layanan, portofolio, menu, pengaturan | Semua teks bisa diubah |
| 7. Pengamanan | Pengguna, sampah, log, SEO, tes | Tes lulus |
| 8. Deploy | Unggah ke cPanel | Website live |

## 4. Deliverable
1. Source code (Git).
2. Database awal (`.sql`) dan migrasi.
3. Akun Super Admin pertama.
4. `README.md` dan `docs/deploy.md`.

## 5. Asumsi
- Source code website lama (HTML, CSS, JS, gambar) tersedia.
- Hosting cPanel mendukung PHP 8.3+ beserta ekstensi `intl`, `mbstring`, `pdo_mysql`, `fileinfo`, `gd`, `zip`.
- Komputer pengembang punya PHP, Composer, dan MySQL (Node.js tidak dibutuhkan).

## 6. Risiko
| Risiko | Penanganan |
|---|---|
| Hosting belum mendukung PHP 8.3 | Cek "Select PHP Version" sebelum tahap 1. Jika tidak ada, upgrade paket atau pindah hosting |
| Tanpa SSH di hosting | Jalankan Composer di lokal, impor database lewat phpMyAdmin |
| Tampilan berubah saat migrasi | Pakai CSS lama apa adanya, bandingkan screenshot per halaman |
| Teks EN lama ada di JavaScript | Diaudit pada tahap 0 lalu dipindahkan ke database |
| AI mengarang konten | Aturan di `AGENTS.md`: teks hanya dari folder `legacy/` |

## 7. Kriteria Selesai
- [ ] Admin bisa menambah mitra, mengunggah logo, dan menukar posisinya.
- [ ] Admin bisa mengganti foto, nama, jabatan, urutan, dan tingkat manajemen.
- [ ] Admin bisa menerbitkan Artikel dan Blog, lengkap dengan gambar.
- [ ] Admin bisa mengubah teks semua halaman, layanan, portofolio, dan kontak.
- [ ] Semua halaman publik tampil benar dalam ID dan EN, di HP dan desktop.
- [ ] URL lama mengarah ke halaman baru.
- [ ] Editor tidak bisa membuka menu Pengguna dan Pengaturan.
- [ ] Website live di cPanel dengan `APP_DEBUG=false`.
