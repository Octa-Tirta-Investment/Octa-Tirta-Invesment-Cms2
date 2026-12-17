# Laporan Proyek Dashboard Admin CMS
## PT. Octa Tirta Investment

**Disusun untuk:** Pemilik / Manajemen PT. Octa Tirta Investment  
**Tanggal:** 17 Desember 2026  
**Status:** Selesai dikembangkan, siap masuk tahap persiapan online (deploy)  
**Lokasi proyek:** `D:\Octa tirta Invesment\octa-cms`  
**Teknologi:** Laravel 13, Filament 5, PHP 8.3+, MySQL/MariaDB 10.3+, Blade + CSS/JS desain lama

---

## 1. Ringkasan Eksekutif

Website PT. Octa Tirta Investment sebelumnya berupa website statis (file HTML). Setiap perubahan teks,
gambar, menu, artikel, atau data orang harus dilakukan dengan mengubah kode/file secara langsung oleh
orang yang paham HTML.

Proyek ini mengubah website tersebut menjadi **CMS (Content Management System)** dengan dashboard admin
berbasis web. Artinya:

- Owner dan staf yang diberi akses dapat mengubah isi website sendiri lewat browser, tanpa menyentuh kode.
- Tampilan publik dipertahankan mengikuti desain website lama.
- Isi website tersimpan di database, bukan lagi tersebar di file HTML.
- Tersedia hak akses (Super Admin dan Editor), riwayat aktivitas, Sampah/Pulihkan, keamanan unggahan,
  SEO, dan halaman bilingual Indonesia/English.

Seluruh pekerjaan pengembangan inti dan pengujian sudah selesai. Yang belum dilakukan adalah:
(1) pembuatan database MySQL produksi, (2) deploy ke hosting cPanel, dan (3) beberapa keputusan konten
dari owner. Rinciannya ada di bagian **Yang Masih Kurang**.

---

## 2. Fitur Website Publik

| Fitur | Penjelasan | Manfaat untuk perusahaan |
|---|---|---|
| 8 halaman utama | Beranda, Tentang Kami, Manajemen, Tim Ahli, Layanan, Portofolio, Blog & Artikel, Hubungi Kami | Semua halaman resmi tersedia dan konsisten |
| Halaman baru buatan admin | Admin bisa membuat halaman tambahan dengan alamat `/halaman/<slug>` | Bisa menambah halaman promosi, karier, program, dsb. tanpa developer |
| Dwibahasa Indonesia & English | Semua konten utama punya kolom ID dan EN; jika EN kosong otomatis memakai ID | Menjangkau calon mitra/klien internasional |
| Menu header & footer dinamis | Label menu, submenu, tautan, urutan, dan tampil/sembunyi diatur dari admin | Menu bisa diubah kapan saja |
| Hero Beranda | Slider gambar/video MP4, teks, tombol, urutan slide diatur dari admin | Banner utama mudah diperbarui |
| Profil & Manajemen | Susunan manajemen per tingkat, foto, jabatan, urutan, tampil/sembunyi | Informasi manajemen selalu aktual |
| Tim Ahli & Bersertifikat | Daftar tim ahli dan orang bersertifikat beserta sertifikatnya | Menambah kredibilitas perusahaan |
| Sertifikat | Judul, kategori (mis. PPPA/AMDAL), gambar, pemilik, urutan | Sertifikat bisa ditambah/diganti sendiri |
| Mitra | Logo, nama, tautan website, urutan mitra | Portofolio kemitraan mudah diperbarui |
| Layanan | Judul, deskripsi, poin fitur bernomor, gambar opsional, tampil di footer | Menjelaskan layanan secara terstruktur |
| Portofolio | Daftar proyek + halaman detail, ringkasan, klien, lokasi, kapasitas, tahun, sampul | Meningkatkan kepercayaan calon klien |
| Isi proyek portofolio | Blok teks, daftar poin, langkah proses, tabel perbandingan (mis. SWRO vs BWRO), gambar, galeri foto | Proyek teknis bisa dijelaskan lengkap seperti proposal |
| Artikel & Blog | Artikel/blog, kategori, pencarian, filter, paginasi, artikel terkait, pratinjau | Menjaga website aktif dan mudah ditemukan Google |
| Editor artikel (Rich Editor) | Judul, paragraf, daftar, tabel, tautan, gambar di dalam isi, kutipan, blok kode | Penulisan artikel nyaman tanpa HTML manual |
| Draf, Terbit, Terjadwal | Status draf/terbit dan tanggal terbit di masa depan (tanpa perlu cron) | Konten bisa disiapkan lebih dulu |
| Hubungi Kami | Kartu WhatsApp, Email, YouTube; nomor/tautan diatur dari satu tempat | Kontak selalu konsisten di seluruh website |
| Audio latar | Musik latar dan sakelar hidup/mati | Pengalaman website sesuai desain lama |
| Meta SEO | Meta title, meta description, canonical, Open Graph untuk halaman dan artikel | Membantu tampilan di Google dan media sosial |
| `sitemap.xml` | Daftar semua halaman, artikel, dan proyek terbit versi ID & EN | Mempermudah Google mengindeks website |
| Halaman 403 & 404 bergaya | Halaman akses ditolak dan tidak ditemukan memakai tampilan website | Pengalaman pengunjung tetap rapi |
| Tampilan responsif | Mengikuti desain dan CSS/JS website lama untuk desktop dan HP | Tidak mengubah tampilan yang sudah dikenal |

---

## 3. Fitur Dashboard Admin

Alamat admin setelah dijalankan di komputer: **http://localhost:8000/admin**.  
Semua label menu dan tombol berbahasa Indonesia.

### 3.1 Daftar Menu

| Menu | Isi | Akses |
|---|---|---|
| **Dashboard** | Ringkasan jumlah Mitra, Data Orang, Artikel/Blog Terbit & Draf, pintasan, 8 perubahan terakhir; panel admin memakai logo perusahaan + nama lengkap PT. OCTA TIRTA INVESTMENT; kartu & panel mengikuti tema terang/gelap | Super Admin & Editor (panel perubahan terakhir hanya Super Admin) |
| **Manajemen** | Tambah/ubah orang, foto, jabatan ID/EN, tingkat 1–5, urutan, tampil | Super Admin & Editor |
| **Tim Ahli** | Sama seperti Manajemen, untuk kelompok Tim Ahli | Super Admin & Editor |
| **Bersertifikat** | Sama seperti Manajemen, untuk kelompok Bersertifikat | Super Admin & Editor |
| **Sertifikat** | Judul ID/EN, kategori, gambar, pemilik, urutan, tampil | Super Admin & Editor |
| **Data Orang** | Data induk orang: nama, foto (disarankan 4:5), pendidikan, bio, dipakai di bagian mana | Super Admin & Editor |
| **Mitra** | Nama, logo, tautan website, urutan (geser/Naik/Turun), tampil | Super Admin & Editor |
| **Menu** | Label menu header/footer ID/EN, tautan halaman/URL, submenu, urutan, tampil | **Super Admin saja** |
| **Umum & Kontak** | Nama perusahaan, tagline, logo, favicon, alamat, email, telepon, WhatsApp, YouTube, teks hak cipta, audio | **Super Admin saja** |
| **Teks Website** | 45 label antarmuka dalam 7 kelompok (ID/EN): footer, blog, layanan, portofolio, halaman galat, dll. | **Super Admin saja** |
| **Pengguna** | Tambah/ubah akun admin, peran (Super Admin/Editor), aktif/nonaktif, password, login terakhir | **Super Admin saja** |
| **Log Aktivitas** | Riwayat perubahan: waktu, pengguna, aksi, modul, data, ringkasan perubahan (hanya baca) | **Super Admin saja** |
| **Halaman** | Daftar halaman, edit halaman, kelola **Bagian halaman**: tambah/ubah/urutkan/tampil/sembunyikan, meta SEO | Super Admin & Editor |
| **Artikel & Blog** | CRUD artikel/blog, sampul, isi rich editor, kategori, penulis, status, tanggal terbit, pratinjau | Super Admin & Editor |
| **Kategori** | Nama ID/EN, slug, urutan, jumlah tulisan | Super Admin & Editor |
| **Layanan** | Judul, slug, deskripsi, poin fitur ID/EN, gambar, tampil & tampil di footer, urutan | Super Admin & Editor |
| **Portofolio** | Info proyek, blok konten dinamis, galeri foto, status Draf/Terbit, unggulan, urutan | Super Admin & Editor |

### 3.2 Fitur Pengelolaan Konten

- **Tambah, ubah, hapus** di semua modul konten.
- **Urutan ganda**: drag-and-drop (tombol **Urutkan**) dan tombol **Naik/Turun**.
- **Sampah & Pulihkan**: semua modul konten punya filter **Sampah**, aksi **Pulihkan**, dan **Hapus permanen**.
  Editor hanya bisa menghapus ke Sampah; hapus permanen hanya Super Admin.
- **Pencarian dan filter** di tabel admin.
- **Tampil/Sembunyi** tanpa menghapus data (bagian halaman, layanan, mitra, orang, sertifikat).
- **Slug otomatis** dari judul Indonesia, dicek unik; setelah artikel/proyek terbit, slug tidak berubah sendiri.
- **Pratinjau artikel** sebelum terbit (hanya untuk admin yang login).
- **Pratinjau gambar** dan bantuan teks berbahasa Indonesia di setiap form.

### 3.3 Keamanan & Hak Akses

| Fitur | Penjelasan |
|---|---|
| Peran Super Admin & Editor | Editor hanya mengelola konten; menu Pengguna, Menu, Umum & Kontak, Teks Website, dan Log Aktivitas terkunci untuk Super Admin |
| Policy di server | Pembatasan bukan hanya menyembunyikan menu; URL langsung oleh Editor mendapat halaman 403 |
| Super Admin terakhir dilindungi | Super Admin aktif terakhir tidak bisa dihapus, dinonaktifkan, atau diturunkan |
| Akun nonaktif/terhapus ditolak | Akun nonaktif atau di Sampah tidak bisa masuk panel |
| Hapus permanen dibatasi | Hanya Super Admin yang bisa menghapus permanen |
| Log aktivitas | Mencatat pembuatan, perubahan, hapus Sampah, pulihkan, hapus permanen; **tidak menyimpan password/token** |
| Unggah aman & mudah | Hanya JPG/PNG/WebP maks 50 MB, MP4 maks 20 MB, audio MP3/M4A/MPEG maks 10 MB; SVG/PHP/file palsu ditolak; foto orang langsung tersimpan tanpa langkah potong paksa |
| Nama file acak | File unggahan diberi nama acak agar aman dan tidak bentrok |
| Optimasi gambar | Gambar lebih lebar dari 1920 px diperkecil otomatis, format & proporsi dipertahankan |
| Sanitasi HTML | HTML dari editor disaring saat ditampilkan (mencegah script/iframe/atribut berbahaya) |
| Anti-XSS | Teks admin di-escape di halaman publik; HTML mentah tidak merusak tampilan |
| Cache pengaturan | Pengaturan situs dibaca hemat (satu query per permintaan) untuk performa |
| Eager loading | Query tabel admin dioptimalkan untuk mengurangi N+1 |
| Tes otomatis | **295 tes lulus (2.657 assertion)** di SQLite & MariaDB, mencakup fitur, akses, unggah, XSS, sitemap, halaman galat, performa |
| Format kode | `pint --test` bersih untuk seluruh kode |

---

## 4. Keuntungan untuk PT. Octa Tirta Investment

| Keuntungan | Penjelasan | Dampak bagi perusahaan |
|---|---|---|
| **Tidak bergantung developer untuk update** | Teks, gambar, menu, artikel, portofolio, data orang bisa diubah sendiri dari browser | Menghemat biaya jasa developer berulang |
| **Update lebih cepat** | Perubahan konten selesai dalam hitungan menit, langsung tampil di website | Respons cepat terhadap kebutuhan pasar/klien |
| **Tampilan tetap familiar** | Desain, CSS, dan JS lama dipertahankan | Tidak perlu sosialisasi ulang ke pelanggan |
| **Kontrol akses** | Super Admin vs Editor, menu sensitif terkunci, hapus permanen dibatasi | Mengurangi risiko kesalahan atau data hilang |
| **Keamanan data** | Sampah & Pulihkan, log aktivitas, validasi unggah, sanitasi HTML, XSS terlindungi | Data konten lebih aman dan bisa diaudit |
| **Konsistensi informasi** | Kontak, menu, footer, layanan, dan teks diambil dari satu sumber data | Tidak ada nomor/alamat berbeda antar halaman |
| **Jangkauan internasional** | Versi Indonesia & English dengan fallback otomatis | Membuka peluang kerja sama luar negeri |
| **Kesiapan SEO** | Meta title/description, canonical, Open Graph, `sitemap.xml`, konten terstruktur | Website lebih mudah ditemukan di Google |
| **Mudah dikembangkan** | Struktur Laravel + Filament yang rapi, terdokumentasi, dan teruji | Penambahan fitur di masa depan lebih murah dan aman |
| **Profesionalisme** | Panel admin berbahasa Indonesia, alur rapi, pratinjau, Sampah, log | Meningkatkan citra perusahaan di mata mitra/klien |
| **Skalabilitas konten** | Bisa menambah halaman, artikel, layanan, proyek, mitra, orang tanpa ubah kode | Website tumbuh mengikuti bisnis |

### Ilustrasi penghematan (indikatif)

Jika setiap perubahan konten harus memanggil developer dengan biaya rata-rata Rp 250.000–Rp 500.000 per
perubahan, dan dalam setahun ada 30–60 perubahan (ganti foto, tambah berita, ubah layanan, tambah proyek),
biaya yang bisa dihemat adalah sekitar **Rp 7.500.000–Rp 30.000.000 per tahun**, belum termasuk waktu
tunggu dan biaya koordinasi. Angka ini ilustrasi; besarnya tergantung frekuensi perubahan konten.

---

## 5. Harga yang Sesuai untuk Proyek Ini

> **Catatan:** angka berikut adalah **estimasi/rekomendasi harga jasa pembuatan** di pasar Indonesia
> untuk proyek custom dengan lingkup seperti ini, bukan harga resmi yang ditetapkan asosiasi. Harga final
> bisa menyesuaikan kesepakatan, lokasi, pengalaman vendor, dan apakah termasuk PPN.

### 5.1 Rincian nilai pekerjaan

| Komponen pekerjaan | Estimasi harga | Catatan |
|---|---:|---|
| Analisis website lama, migrasi konten & 43 media | Rp 2.500.000 – Rp 3.500.000 | Membaca HTML/CSS/JS lama, menyalin data dan gambar ke CMS |
| Fondasi Laravel 13 + Filament 5, login, peran & policy | Rp 2.500.000 – Rp 3.500.000 | Termasuk keamanan akun dan pembatasan akses |
| Modul Data Orang, Manajemen, Tim Ahli, Bersertifikat, Sertifikat, Mitra | Rp 3.500.000 – Rp 5.000.000 | Termasuk foto, urutan, tingkat, Sampah/Pulihkan |
| Modul Halaman + bagian halaman dinamis + meta SEO | Rp 3.000.000 – Rp 4.000.000 | Termasuk 11 jenis blok dan halaman baru |
| Modul Artikel & Blog + Kategori + Rich Editor + pratinjau/jadwal | Rp 3.000.000 – Rp 4.000.000 | Termasuk sanitasi HTML dan gambar di dalam isi |
| Modul Layanan + Portofolio (blok konten, tabel perbandingan, galeri) | Rp 3.500.000 – Rp 4.500.000 | Termasuk halaman detail proyek |
| Dwibahasa ID/EN, Menu, Umum & Kontak, Teks Website | Rp 1.500.000 – Rp 2.500.000 | Termasuk 45 label teks yang editable |
| Keamanan unggah, anti-XSS, Sampah semua modul, Log Aktivitas, `sitemap.xml`, 403/404 | Rp 2.000.000 – Rp 3.000.000 | Termasuk optimasi gambar maks 1920 px |
| QA, 295 tes otomatis, uji browser, dokumentasi, training & serah terima | Rp 2.000.000 – Rp 3.000.000 | Termasuk dokumentasi teknis dan panduan admin |
| **Total** | **Rp 23.500.000 – Rp 33.000.000** | |

### 5.2 Rekomendasi harga penawaran

| Skenario | Kisaran harga | Cocok untuk |
|---|---:|---|
| Freelancer senior / studio kecil | **Rp 24.000.000 – Rp 28.000.000** | Pemilik yang mencari nilai terbaik |
| **Rekomendasi utama proyek ini** | **Rp 28.000.000** | Lingkup lengkap seperti saat ini |
| Agency / software house | **Rp 32.000.000 – Rp 38.000.000** | Termasuk project manager, desain, dan garansi lebih panjang |

**Rekomendasi angka yang wajar ditagihkan untuk proyek ini: Rp 28.000.000** (di tengah kisaran
Rp 24.000.000–Rp 33.000.000). Angka ini mencerminkan pekerjaan yang cukup besar: 17 menu admin
(termasuk Dashboard), 10+ modul konten, dwibahasa, editor artikel, blok portofolio, keamanan, 295 tes otomatis, dan migrasi
media lama.

**Saran skema pembayaran:**
- DP 50% saat mulai: Rp 14.000.000
- 40% setelah uji terima (UAT) di komputer/local: Rp 11.200.000
- 10% setelah live di hosting & serah terima: Rp 2.800.000

**Biaya opsional di luar harga pembuatan:**
- Pemeliharaan bulanan (backup, update keamanan, perbaikan kecil, monitoring): **Rp 1.000.000–1.500.000/bulan**
- Hosting cPanel + domain + SSL + email: sesuai paket penyedia, bukan bagian harga pembuatan
- Fitur tambahan di luar lingkup (mis. formulir kontak + notifikasi email, 2FA, halaman statistik pengunjung,
  backup otomatis): dihitung terpisah berdasarkan kesepakatan

---

## 6. Yang Masih Kurang / Perlu Dilengkapi

| Area | Kondisi saat ini | Rekomendasi | Prioritas |
|---|---|---|---|
| **Deploy ke hosting** | Belum dilakukan; aplikasi masih berjalan lokal di Windows | Jalankan Tahap 8: siapkan paket, unggah ke cPanel, atur domain/SSL/document root | **Tinggi** |
| **Database MySQL produksi** | Database `octa_cms` belum dibuat di MySQL lokal; data uji browser memakai SQLite sementara | Buat database `octa_cms`, jalankan `migrate --seed` sekali, lalu ganti ke MySQL | **Tinggi** |
| **Batas unggah PHP server** | Default PHP membatasi unggahan; gambar bisa sampai 50 MB | Atur `upload_max_filesize = 64M`, `post_max_size = 80M`, `max_execution_time = 180`, `memory_limit = 512M` | **Tinggi** |
| **Keputusan konten dari owner** | Beberapa data masih menunggu jawaban: URL YouTube, jabatan resmi Wisnu Salman, nama & jabatan pemilik `Images/9.PNG`, fungsi audio, nama mitra yang belum bernama, caption BAIS | Isi `docs/keputusan.md` lalu perbarui lewat menu admin | **Tinggi** |
| **Uji terima (UAT) owner** | Belum diuji langsung oleh owner di MySQL | Lakukan uji klik semua menu dan perubahan konten sebelum live | **Tinggi** |
| **Formulir kontak** | Halaman Hubungi Kami masih berupa tautan WhatsApp, Email, YouTube (sesuai desain lama); belum ada formulir yang mengirim email | Tambah formulir kontak + notifikasi email bila dibutuhkan | Sedang |
| **Verifikasi 2 langkah (2FA)** | Belum ada (sengaja belum dikerjakan) | Tambahkan 2FA untuk Super Admin jika keamanan ingin lebih ketat | Sedang |
| **Riwayat versi konten** | Log aktivitas mencatat perubahan, tetapi belum ada fitur mengembalikan konten ke versi sebelumnya | Tambah versioning/restore bila diperlukan | Sedang |
| **Aset tampilan memakai CDN** | Layout publik masih memuat Tailwind CDN dan Google Fonts dari internet | Pertahankan untuk sekarang; pertimbangkan menyalin aset ke server agar tidak bergantung internet | Sedang |
| **Kebijakan Sampah** | Data di Sampah disimpan terus sampai dihapus permanen | Tetapkan kebijakan pembersihan berkala atau fitur auto-purge | Rendah |
| **Pustaka media terpusat** | Unggahan masih per field/menu; belum ada manajer media terpusat | Tambah media library bila volume gambar membesar | Rendah |
| **Kompresi/transcoding video** | Video MP4 hanya dicek ukurannya; belum dikompres otomatis | Kompres manual sebelum unggah atau tambah pemrosesan video di server | Rendah |
| **Statistik pengunjung** | Dashboard hanya menampilkan jumlah konten dan log aktivitas, belum ada analitik pengunjung | Hubungkan Google Analytics atau tambah ringkasan kunjungan | Rendah |
| **Backup otomatis & monitoring** | Belum ada backup otomatis dan pemantauan error | Aktifkan backup cPanel rutin dan monitoring uptime | Sedang |
| **Pembersihan file yatim** | File yang diunggah lalu diganti tidak otomatis dihapus dari disk | Tambah pembersih berkas tidak terpakai bila disk mulai penuh | Rendah |
| **Dokumentasi deploy** | `docs/deploy.md` belum dibuat | Dibuat pada Tahap 8 sebelum online | **Tinggi** |

---

## 7. Kesimpulan

Dashboard admin CMS ini sudah **memenuhi kebutuhan pengelolaan konten website PT. Octa Tirta Investment**:
lengkap, aman, teruji, dwibahasa, dan mempertahankan tampilan lama. Nilai wajar proyek ini berada di
kisaran **Rp 24.000.000–Rp 33.000.000**, dengan rekomendasi harga **Rp 28.000.000** untuk lingkup lengkap.

Sebelum website dipakai online, ada tiga hal utama yang perlu diselesaikan: **membuat database MySQL
produksi**, **deploy ke hosting cPanel** (termasuk SSL, batas unggah PHP, dan backup), serta **menjawab
keputusan konten yang masih tertunda**. Setelah itu website siap dioperasikan oleh staf tanpa perlu
mengubah kode.
