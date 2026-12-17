# Prompting untuk OpenCode (versi 2)

## Persiapan (sekali saja)

1. Pasang PHP 8.3+, Composer, MySQL/MariaDB minimal 10.3 (misalnya Laragon/XAMPP), Git, dan OpenCode.
2. Susun folder `octa-cms/` berisi `AGENTS.md`, `README.md`, `docs/` (termasuk `docs/prompt-opencode.md`), dan `legacy/`.
3. Isi `legacy/` dengan **semua** isi `public_html` website lama (cPanel > File Manager > Compress > Download).
4. Buat database kosong `octa_cms`.
5. Di folder `octa-cms` jalankan `git init`, `git add -A`, `git commit -m "awal"`, lalu `opencode`.
6. Ketik `/models` dan pilih model coding terkuat yang Anda punya. Hasil sangat tergantung model.

## Cara Menjalankan Setiap Tahap

1. Ketik `/new` (sesi baru, supaya AI tidak bingung oleh percakapan lama).
2. Tempel **satu** prompt.
3. AI akan menulis rencana. Baca, lalu balas `lanjut`, atau tulis koreksinya.
4. Setelah selesai, kerjakan daftar **Cek sendiri**.
5. Jika ada yang salah, perbaiki dulu di sesi yang sama (lihat Prompt Tambahan).
6. Jika sudah benar: `git add -A` lalu `git commit -m "tahap N"`. Jangan lanjut sebelum di-commit.

`/undo` membatalkan perubahan dari pesan terakhir.

---

## Tahap 0: Audit (pakai agent **Plan**, tombol Tab)

```
TAHAP 0: AUDIT. Jangan mengubah atau membuat file apa pun.

Baca: @AGENTS.md @docs/prd.md @docs/scope.md @docs/database.md
Periksa seluruh folder legacy/, termasuk isi CSS dan JS.

Laporkan:
1. Daftar halaman, CSS, JS, font, gambar, video, audio.
2. Cara kerja tombol ID/EN dan di mana teks Inggris disimpan. Sebutkan teks
   yang belum punya versi Inggris.
3. Cara file audio dipakai.
4. Struktur menu, termasuk submenu, di desktop dan HP.
5. Gambar yang dirujuk tetapi tidak ada, termasuk beda huruf besar/kecil.
6. Setiap perbedaan antara legacy/ dan docs/ (jumlah data, nama, jabatan,
   layout). Kutip nama file dan barisnya.
7. Pertanyaan yang harus saya jawab, masing-masing dengan saran Anda.

Jika sesuatu tidak bisa Anda pastikan dari file, tulis "belum pasti".
```

## Tahap 0B: Keputusan Anda (ganti ke agent **Build**, sesi yang sama)

Isi dulu bagian dalam kurung siku.

```
Simpan laporan audit ke docs/audit-legacy.md. Lalu catat keputusan saya di
docs/keputusan.md dan sesuaikan dokumen di docs/ yang terdampak.

1. Nomor WhatsApp yang benar: [628151884883]
2. URL channel YouTube: [isi URL, atau "sembunyikan tombol"]
3. Jabatan resmi Wisnu Salman: [..]
4. Nama dan jabatan resmi Indah Sari: [..]
5. Fungsi audio: [tetap putar / matikan]
6. Nama mitra yang belum bernama: [..]
7. Jawaban pertanyaan audit lainnya: [..]

Jangan mengubah legacy/. Buat juga docs/progress.md berisi daftar tahap.
```

---

## Tahap 1: Fondasi

```
TAHAP 1: FONDASI (AUTH-1, AUTH-2, AUTH-3)

Baca: @docs/scope.md @docs/database.md @docs/design-brief.md @docs/keputusan.md

Kerjakan:
1. Pasang Laravel 13. Folder ini tidak kosong: buat di folder sementara lalu
   pindahkan (termasuk file tersembunyi), tanpa menimpa AGENTS.md, README.md,
   docs/, legacy/, .git/.
2. Pasang Filament 5 dengan panel di /admin.
3. Konfigurasi MySQL, locale id, timezone Asia/Jakarta.
4. Disk "uploads": root env('UPLOADS_ROOT', public_path('uploads')), url
   APP_URL/uploads, visibility public, dan jadikan disk default Filament.
5. Tabel users: role (super_admin, editor), is_active, last_login_at. Model User
   mengimplementasikan FilamentUser.
6. Halaman profil (ubah nama dan password) dan reset password. Di lokal pakai
   MAIL_MAILER=log.
7. Seeder super admin dari ADMIN_EMAIL dan ADMIN_PASSWORD (firstOrCreate, gagal
   dengan pesan jelas jika password kosong).
8. Warna utama panel #1E4B33. Logo lama berwarna putih, jadi jangan taruh di
   latar putih: pakai nama teks atau latar gelap.
9. Tes memakai SQLite in-memory, bukan database kerja.
10. composer require laravel/boost --dev (saya yang menjalankan boost:install).

Selesai jika:
- Login, logout, ubah password berfungsi.
- Akun nonaktif ditolak (ada tes).
- php artisan test lulus.
```
**Setelah tahap ini**, di terminal jalankan `php artisan boost:install` dan pilih OpenCode. Boost memberi AI akses ke dokumentasi Laravel yang sesuai versi. Isi `AGENTS.md` Anda tetap aman.

**Cek sendiri:** buka `/admin`, login, ganti password, logout.

## Tahap 2: Database dan Data Awal

```
TAHAP 2: DATABASE DAN DATA AWAL

Baca: @docs/database.md @docs/audit-legacy.md @docs/keputusan.md

Kerjakan:
1. Semua migrasi, model, relasi, dan factory sesuai docs/database.md.
2. Trait dwibahasa: $model->t('title') memakai bahasa aktif, fallback ke "id"
   jika kosong.
3. Ekstrak teks ID dan EN dari legacy/ ke file data di database/seeders/data/.
   Salin teks persis, jangan diringkas atau diperbaiki ejaannya.
4. Seeder mengisi SEMUA data di bagian "Data Awal", termasuk settings, pages,
   page_sections, dan menu_items.
5. Seeder menyalin media dari legacy/ ke public/uploads dengan nama aman.
6. Seeder memakai firstOrCreate: menjalankannya lagi tidak boleh menggandakan
   data atau menimpa perubahan dari admin.

Selesai jika:
- php artisan migrate --seed sukses, dan dijalankan kedua kali jumlahnya tetap.
- Tampilkan tabel jumlah data: harapan vs hasil. Jika beda, jelaskan, jangan
  dipaksakan.
- Tampilkan daftar teks yang belum punya versi EN.
```
**Cek sendiri:** bandingkan beberapa nama, jabatan, dan paragraf dengan website lama.

## Tahap 3: Website Publik

Sebelum menempel prompt, buka dua terminal dan biarkan berjalan:
`php artisan serve` dan `php -S 127.0.0.1:8001 -t legacy`

```
TAHAP 3: WEBSITE PUBLIK (GEN-1)

Baca: @docs/audit-legacy.md @docs/database.md @docs/design-brief.md
Website baru: http://127.0.0.1:8000, website lama: http://127.0.0.1:8001
(keduanya sudah saya jalankan).

Kerjakan satu halaman dulu (Beranda), tunjukkan hasilnya, tunggu saya setuju,
baru halaman lain.

1. Ubah halaman legacy/ menjadi Blade dengan layout bersama. Pakai CSS dan JS
   lama apa adanya.
2. Semua teks, gambar, menu, footer, dan copyright (tahun otomatis) dari database.
3. URL: /, /tentang-kami, /manajemen, /tim-ahli, /portofolio, /layanan, /blog,
   /hubungi-kami. Inggris berawalan /en. Tombol ID/EN menjadi tautan, skrip
   terjemahan lama dilepas.
4. Sementara ini /blog menampilkan artikel lama (daftar dibuat di Tahap 5).
5. Redirect 301 untuk index.html, tentang.html, Manajemen.html, tim_ahli.html,
   portofolio.html, layanan.html, blog.html, hubungi.html.
6. Gambar memakai lazy-load, kecuali bagian paling atas.
7. Ambil screenshot lama dan baru dengan Playwright pada lebar 1920 dan 390,
   simpan di docs/screenshot/, lalu bandingkan.

Selesai jika:
- Semua halaman status 200 dalam ID dan EN, redirect punya tes.
- Tidak ada aset 404 dan tidak ada error di console.
- Ada daftar perbedaan tampilan yang tersisa (tulis "tidak bisa saya pastikan"
  jika Anda tidak bisa melihat gambar).
```
**Cek sendiri:** buka kedua website berdampingan, di desktop dan HP. Coba menu, lightbox, video, tombol bahasa.

## Tahap 4A: Mitra (menjadi contoh pola)

```
TAHAP 4A: MITRA (MTR-1, MTR-2, MTR-3)

Baca: @docs/prd.md @docs/user-flow.md @docs/design-brief.md

Kerjakan resource Filament "Mitra":
1. Kolom daftar: logo, nama, toggle Tampil.
2. Form: nama (wajib), logo (wajib, JPG/PNG/WebP maks 2 MB, pratinjau), URL.
3. Urutkan dengan drag-and-drop, ditambah aksi Naik dan Turun. Data baru masuk
   urutan terakhir.
4. Hapus dengan konfirmasi, filter Sampah, Pulihkan.
5. Halaman publik tetap rapi untuk 1, 12, atau 30 logo.
6. Tulis tes untuk tambah, urutkan, sembunyikan, validasi file.

Selesai jika: perubahan di admin terlihat di Beranda. Catat pola ini di
docs/progress.md untuk dipakai modul berikutnya.
```
**Cek sendiri:** tambah mitra, geser ke posisi pertama, sembunyikan, hapus, pulihkan.

## Tahap 4B: Manajemen, Tim Ahli, Sertifikat

```
TAHAP 4B: ORANG DAN SERTIFIKAT (ORG-1 sampai ORG-6)

Baca: @docs/prd.md @docs/database.md @docs/user-flow.md
Ikuti pola modul Mitra.

Kerjakan:
1. Menu "Data Orang": nama, foto dengan crop (rasio mengikuti CSS lama),
   pendidikan, bio. Orang yang masih punya posisi tidak bisa dihapus; tampilkan
   pesan yang jelas.
2. Menu "Manajemen", "Tim Ahli", "Bersertifikat": person_placements per group.
   Form: pilih orang atau buat baru, bisa mengedit nama dan foto dari form itu,
   jabatan ID/EN, tingkat 1-5, foto khusus (opsional), toggle Tampil.
3. Urutan:
   - Daftar diurutkan level lalu sort_order.
   - Drag-and-drop hanya aktif setelah filter "Tingkat" dipilih.
   - Aksi Naik/Turun menukar posisi dalam tingkat yang sama.
   - Aksi Naik tingkat/Turun tingkat, masuk ke urutan terakhir tingkat tujuan.
4. Publik: satu baris per tingkat, terpusat, turun baris di HP. Jika semua orang
   setingkat, tampilan harus sama dengan website lama.
5. Menu "Sertifikat": judul, kategori, gambar, pemilik, urutan. Lightbox lama
   tetap jalan.

Selesai jika: ada tes bahwa urutan dan tingkat yang diubah muncul di halaman
publik, dan ganti nama orang berlaku di semua bagian.
```
**Cek sendiri:** ganti foto dan jabatan, pindahkan satu orang ke tingkat 2, lihat di HP.

## Tahap 5: Artikel dan Blog

```
TAHAP 5: ARTIKEL DAN BLOG (ART-1 sampai ART-7)

Baca: @docs/prd.md @docs/database.md @docs/design-brief.md

Kerjakan:
1. Resource Kategori dan Tulisan (tipe artikel/blog), tab Indonesia dan English.
2. Rich editor: heading, daftar, tautan, tabel, gambar (tersimpan di disk
   uploads, maks 2 MB). Sanitasi saat ditampilkan tanpa membuang elemen tersebut.
3. Slug otomatis dari judul ID, unik, bisa diedit, tidak berubah sendiri setelah
   terbit.
4. Draf/Terbit, jadwal terbit, pratinjau draf hanya untuk admin yang login.
5. /blog: tab Semua/Artikel/Blog, filter kategori, pencarian, paginasi 9,
   tampilan saat kosong. Detail /blog/{slug} dengan meta SEO dan artikel terkait.
6. Artikel lama pindah ke halaman detailnya, gambar dan format tetap utuh.

Selesai jika: tes membuktikan draf dan tulisan terjadwal tidak bisa dibuka
publik, termasuk lewat URL langsung dan pencarian.
```
**Cek sendiri:** tulis satu artikel bergambar, simpan draf, pratinjau, terbitkan.

## Tahap 6A: Umum, Kontak, Menu

```
TAHAP 6A: PENGATURAN DAN MENU (SET-1, SET-2, NAV-1)

Baca: @docs/prd.md @docs/database.md

Kerjakan:
1. Halaman "Umum & Kontak": nama perusahaan, tagline, logo, favicon, alamat,
   email, telepon, WhatsApp, YouTube, audio (unggah MP3/M4A/MPEG maks 10 MB,
   aktif/nonaktif), teks copyright.
2. Normalkan WhatsApp: "0815-188-4883" dan "+62 815 188 4883" menjadi
   628151884883 (buat tes).
3. YouTube kosong berarti tombolnya disembunyikan.
4. Menu header dan footer: label ID/EN, tautan ke halaman atau URL, submenu satu
   tingkat, urutan, tampil.

Selesai jika: mengubah kontak di satu tempat mengubah header, footer, dan halaman
Hubungi Kami.
```
**Cek sendiri:** ubah alamat, klik tombol WhatsApp dari HP.

## Tahap 6B: Halaman

```
TAHAP 6B: ISI HALAMAN (PG-1, PG-2, PG-3, SET-3)

Baca: @docs/prd.md @docs/database.md (bagian Jenis Blok)

Kerjakan:
1. Resource Halaman dengan bagiannya: teks ID/EN, gambar, video, tombol, urutan,
   sembunyikan. Form hanya menampilkan isian yang relevan untuk jenis bloknya.
2. Video hero MP4 maks 20 MB. Batas unggah sementara Livewire bawaannya lebih
   kecil: publish config-nya dan naikkan. Beri tahu saya nilai
   upload_max_filesize dan post_max_size yang harus diset.
3. Meta title dan description per halaman.
4. Buat halaman baru dari blok rich_text dan text_image.

Lalu buat tabel: setiap teks/gambar di website -> menu admin untuk mengubahnya.
Cari teks yang masih tertulis di Blade dan pindahkan ke database.

Selesai jika: tabel tersebut tidak punya baris "belum bisa diubah".
```
**Cek sendiri:** ubah judul hero dan videonya, sembunyikan satu bagian.

## Tahap 6C: Layanan dan Portofolio

```
TAHAP 6C: LAYANAN DAN PORTOFOLIO (SVC-1, PRT-1, PRT-2, PRT-3)

Baca: @docs/prd.md @docs/database.md @docs/design-brief.md

Kerjakan:
1. Layanan: CRUD, poin fitur ID/EN, gambar, urutan, tampil, tampil di footer.
2. Portofolio: CRUD, sampul, galeri, status, dan blok konten: rich_text,
   bullet_list, process_steps, comparison_table (dengan grup baris), image.
3. Proyek SWRO lama harus tampil utuh di /portofolio, sama seperti aslinya.
4. Detail /portofolio/{slug}.

Selesai jika: tabel SWRO vs BWRO dan 9 langkah proses bisa diedit dari admin.
```
**Cek sendiri:** bandingkan halaman Portofolio dengan yang lama, tambah satu proyek uji.

## Tahap 7A: Pengguna dan Hak Akses

```
TAHAP 7A: PENGGUNA (AUTH-4)

Baca: @docs/prd.md @docs/scope.md

Kerjakan:
1. Resource Pengguna, hanya super_admin.
2. Super admin aktif terakhir tidak bisa dihapus, dinonaktifkan, atau diturunkan.
3. Policy semua resource: editor tidak bisa membuka Pengguna, Umum & Kontak,
   Menu, Log, dan tidak bisa hapus permanen.
4. AUTH-5 (2FA): jangan dikerjakan kecuali saya minta.

Selesai jika: ada tes bahwa editor mendapat 403 lewat URL langsung.
```
**Cek sendiri:** buat akun editor, login dengannya, ketik URL halaman pengguna.

## Tahap 7B: Kualitas dan Keamanan

```
TAHAP 7B: KUALITAS (GEN-2, GEN-3, GEN-4)

Baca: @docs/prd.md (bagian 7)

Kerjakan:
1. Pastikan semua modul konten punya Sampah dan Pulihkan.
2. Log aktivitas tanpa password atau token.
3. Dashboard: jumlah mitra, orang, tulisan terbit/draf, perubahan terakhir.
4. sitemap.xml, halaman 403 dan 404 bergaya website.
5. Uji dan perbaiki: unggah file berbahaya, XSS di editor, akses tanpa izin,
   query N+1, gambar diperkecil maks lebar 1920 px.

Selesai jika: semua tes lulus. Laporkan masalah yang ditemukan dan diperbaiki.
```

## Tahap 8: Deploy

```
TAHAP 8: PERSIAPAN DEPLOY. Jangan menyentuh server.

Baca: @README.md (bagian Deploy ke cPanel)

Kerjakan:
1. Tanyakan versi PHP server, ada tidaknya Terminal, dan apakah document root
   bisa diubah.
2. Siapkan paket di folder salinan (agar folder kerja tidak rusak):
   composer install --no-dev, build aset, filament:assets.
3. Zip tanpa .env, node_modules, legacy, .git; public/uploads ikut.
4. Dump SQL dari database lokal. Ingatkan saya bahwa akun admin ikut di dalamnya.
5. Tulis docs/deploy.md: langkah klik demi klik untuk orang awam, termasuk
   backup dan cara mengembalikan website lama jika gagal.

Selesai jika: paket sudah diuji jalan dari folder salinan dengan APP_DEBUG=false.
```
**Cek sendiri:** backup `public_html` sebelum mengunggah apa pun.

---

## Prompt Tambahan

**Audit akhir** (sesi baru, agent Plan, sebelum deploy)
```
Jangan mengubah file. Baca @docs/prd.md dan @docs/scope.md, lalu periksa kodenya.
Buat tabel: ID kebutuhan | terpenuhi/sebagian/belum | bukti (file atau tes).
Jangan percaya docs/progress.md; buktikan dari kode. Urutkan yang paling berisiko.
```

**Ada error**
```
Muncul error saat [langkah]. Pesan lengkap:
[tempel pesan atau isi storage/logs/laravel.log]
Jelaskan penyebabnya dulu dengan bahasa sederhana, baru perbaiki. Tambahkan tes.
Jangan mengubah hal lain.
```

**Tampilan berbeda**
```
Di halaman [nama], lebar layar [desktop/HP], bagian [..] terlihat [..], padahal
di website lama [..]. Perbaiki hanya itu.
```
Lampirkan screenshot jika model Anda bisa membaca gambar.

**AI berputar-putar**
```
Berhenti. Tulis di docs/progress.md: masalahnya, apa yang sudah dicoba, dan dua
pilihan solusi beserta risikonya. Jangan mengubah kode lagi.
```
Lalu `/undo` bila perlu, `/new`, dan minta sesi baru membaca `docs/progress.md`.

**Fitur baru**
```
Saya ingin [fitur]. Baca @docs/scope.md, beri tahu apakah di luar scope, dan
ajukan rencana singkat. Tunggu persetujuan saya.
```
