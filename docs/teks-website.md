# Daftar Teks & Gambar Website — Diubah dari Menu Admin

Semua teks dan gambar yang tampil di website bisa diubah sendiri lewat `/admin` tanpa menyentuh kode.
Dokumen ini memetakan **setiap teks/gambar di website** ke menu admin tempat mengubahnya (Tahap 6B–6C, 7B).

Bahasa: setiap teks yang bisa diubah punya dua kolom — **Indonesia** dan **English**. Bila kolom English
dikosongkan, website bahasa Inggris otomatis memakai teks Indonesia.

Catatan hak akses (Tahap 7A): menu **Pengguna**, **Menu**, **Umum & Kontak**, **Teks Website**, dan **Log
Aktivitas** hanya bisa dibuka **Super Admin**; Editor hanya mengelola konten.

## 1. Menu **Umum & Kontak** (`/admin/pengaturan-umum`)

| Teks / gambar di website | Diubah di bagian |
|---|---|
| Nama perusahaan (header, footer, judul tab, SEO) | Identitas — Nama perusahaan ID / EN |
| Tagline di bawah logo header | Identitas — Tagline header ID / EN |
| Tagline di footer | Identitas — Tagline footer ID / EN |
| Logo (header, footer, serta logo di halaman lain) | Identitas — Logo |
| Favicon (ikon tab browser) | Identitas — Favicon |
| Teks hak cipta footer (tahun otomatis) | Identitas — Teks hak cipta ID / EN |
| Alamat kantor (footer & Hubungi Kami) | Kontak — Alamat ID / EN |
| Email (footer, Hubungi Kami, tombol Email) | Kontak — Email |
| Telepon yang ditampilkan (footer, Hubungi Kami, kartu WhatsApp) | Kontak — Telepon yang ditampilkan |
| Nomor WhatsApp (tautan `wa.me` di footer & Hubungi Kami) | Kontak — Nomor WhatsApp |
| Tautan YouTube (kartu YouTube di Hubungi Kami; kosong = kartu disembunyikan) | Kontak — URL YouTube |
| Musik latar + sakelar hidup/mati | Audio latar |

## 2. Menu **Teks Website** (`/admin/teks-website`)

Label-label antarmuka (bukan isi halaman) yang dulu tertulis di berkas tampilan. Total **42 label** dalam 7 kelompok
(Umum & navigasi, Footer, Beranda, Blog & Artikel, Halaman Layanan, Halaman Portofolio, Halaman galat). Satu baris = satu kolom
kiri (ID) dan satu kolom kanan (EN); kolom EN kosong = memakai teks Indonesia.

| Grup | Kunci pengaturan | Nama kolom di admin |
|---|---|---|
| Umum & navigasi | `umum.bahasa` | Teks "Bahasa:" di menu HP |
| Umum & navigasi | `umum.bahasa_kode_id` | Tombol bahasa Indonesia di menu atas (singkat, mis. "ID") |
| Umum & navigasi | `umum.bahasa_kode_en` | Tombol bahasa Inggris di menu atas (singkat, mis. "EN") |
| Umum & navigasi | `umum.bahasa_nama_id` | Tombol bahasa Indonesia di menu HP (mis. "Indonesia") |
| Umum & navigasi | `umum.bahasa_nama_en` | Tombol bahasa Inggris di menu HP (mis. "English") |
| Umum & navigasi | `umum.telp` | Awalan nomor telepon (footer & kartu WhatsApp) |
| Umum & navigasi | `umum.sertifikat` | Awalan teks alternatif (alt) gambar sertifikat |
| Footer | `footer.tautan_cepat` | Judul kolom "Tautan Cepat" di footer |
| Footer | `footer.layanan` | Judul kolom "Layanan" di footer |
| Footer | `footer.kontak` | Judul kolom "Hubungi Kami" di footer |
| Beranda | `beranda.gambar_1` | Tombol "Gambar 1" di jendela pratinjau sertifikat |
| Beranda | `beranda.gambar_2` | Tombol "Gambar 2" di jendela pratinjau sertifikat |
| Blog & Artikel | `blog.artikel` | Label tipe "Artikel" (kartu artikel terkait & halaman detail) |
| Blog & Artikel | `blog.blog` | Label tipe "Blog" (kartu artikel terkait & halaman detail) |
| Blog & Artikel | `blog.baca_selengkapnya` | Tautan "Baca selengkapnya" di kartu artikel terkait |
| Blog & Artikel | `blog.kosong_judul` | Judul saat belum ada tulisan terbit |
| Blog & Artikel | `blog.kosong_teks` | Penjelasan saat belum ada tulisan terbit |
| Blog & Artikel | `blog.tidak_ditemukan_judul` | Judul saat pencarian/filter tidak menemukan tulisan |
| Blog & Artikel | `blog.tidak_ditemukan_teks` | Penjelasan saat pencarian/filter tidak menemukan tulisan |
| Blog & Artikel | `blog.hapus_filter` | Tombol "Hapus filter" di halaman Blog |
| Blog & Artikel | `blog.navigasi_halaman` | Keterangan navigasi halaman (untuk pembaca layar) |
| Blog & Artikel | `blog.sebelumnya` | Tombol "Sebelumnya" di paginasi Blog |
| Blog & Artikel | `blog.berikutnya` | Tombol "Berikutnya" di paginasi Blog |
| Blog & Artikel | `blog.halaman_nomor` | Keterangan nomor halaman (untuk pembaca layar) |
| Blog & Artikel | `blog.halaman_ini_dari` | Teks "Halaman X dari Y" di bawah daftar tulisan |
| Blog & Artikel | `blog.artikel_terkait` | Judul bagian "Artikel terkait" di detail tulisan |
| Blog & Artikel | `blog.pratinjau` | Kata "Pratinjau" di banner pratinjau admin |
| Blog & Artikel | `blog.pratinjau_teks` | Kalimat banner pratinjau admin |
| Blog & Artikel | `blog.status` | Kata "Status" di banner pratinjau |
| Blog & Artikel | `blog.ubah_di_admin` | Tautan "ubah di admin" di banner pratinjau |
| Blog & Artikel | `blog.kembali` | Tautan "Kembali ke daftar tulisan" di detail tulisan |
| Blog & Artikel | `blog.draf` | Status "Draf" di banner pratinjau |
| Blog & Artikel | `blog.terjadwal` | Status "Terjadwal" di banner pratinjau |
| Blog & Artikel | `blog.terbit` | Status "Terbit" di banner pratinjau |
| Halaman Layanan | `layanan.kosong` | Pesan saat belum ada layanan tampil di halaman Layanan |
| Halaman Portofolio | `portofolio.kosong` | Pesan saat belum ada proyek terbit di halaman Portofolio |
| Halaman Portofolio | `portofolio.kembali` | Tautan "Kembali ke Portofolio" di halaman detail proyek |
| Halaman Galat (403 / 404) | `galat.403_judul` | Judul halaman 403 (akses ditolak) |
| Halaman Galat (403 / 404) | `galat.403_teks` | Penjelasan halaman 403 |
| Halaman Galat (403 / 404) | `galat.404_judul` | Judul halaman 404 (tidak ditemukan) |
| Halaman Galat (403 / 404) | `galat.404_teks` | Penjelasan halaman 404 |
| Halaman Galat (403 / 404) | `galat.kembali` | Tombol "Kembali ke Beranda" di halaman galat |

## 3. Menu **Halaman** (`/admin/halaman`)

### 3.1 Isi tiap halaman (tombol **Ubah** pada baris halaman → daftar **Bagian halaman**)

| Halaman / bagian website | Teks / gambar | Cara mengubah |
|---|---|---|
| Semua halaman | Judul tab & judul halaman, alamat halaman (slug), Meta title, Meta description, status **Terbitkan** | Form halaman (bagian **Halaman** dan **SEO**) |
| Beranda — Hero | Teks kecil di atas judul, judul besar, deskripsi | Bagian **Hero** → Ubah |
| Beranda — Hero | Slide latar: gambar atau video MP4 (maks 20 MB), urutan slide | Bagian **Hero** → Ubah → **Slide latar** |
| Beranda — Hero | Tombol: teks tombol (ID/EN), tautan, gaya (isi/garis) | Bagian **Hero** → Ubah → **Tombol hero** |
| Beranda — "PORTOFOLIO" | Teks kecil di atas judul, judul, paragraf | Bagian **Teks** → Ubah |
| Beranda — Orang bersertifikat | Teks kecil di atas judul, judul | Bagian **Orang bersertifikat** |
| Beranda — Mitra | Teks kecil di atas judul, judul, deskripsi singkat | Bagian **Mitra** |
| Tentang Kami | Teks kecil, judul, paragraf tiap bagian; ikon kartu (bagian ke-2 dst.) | Halaman Tentang Kami → tiap bagian **Teks** |
| Manajemen & Tim Ahli | Teks kecil di atas judul, judul halaman | Bagian **Daftar orang** (isinya dari menu Data Orang) |
| Blog & Artikel | Teks kecil di atas judul, judul halaman daftar tulisan | Bagian **Daftar artikel** |
| Blog & Artikel — Founder & Co-Founder | Nama, foto, jabatan (ID/EN), paragraf tiap orang | Bagian **Kartu Co-Founder** |
| Hubungi Kami | Judul halaman, deskripsi singkat | Bagian **Kartu kontak** |
| Hubungi Kami — kartu | Judul kartu, teks kecil, teks tombol (tautan & detail ikut menu Umum & Kontak) | Bagian **Kartu kontak** |
| Portofolio | Teks kecil di atas judul (mis. "PROYEK KAMI"), judul halaman, deskripsi bagian (opsional) | Halaman Portofolio → bagian **Daftar portofolio** |
| Layanan | Teks kecil di atas judul (opsional), judul halaman, deskripsi bagian (opsional) | Halaman Layanan → bagian **Daftar layanan** |
| Halaman baru buatan admin | Judul halaman, meta SEO, blok **Teks** (teks kecil, judul, paragraf) dan blok **Teks + Gambar** (tambah gambar, posisi kiri/kanan, tombol opsional) | Halaman baru → **Tambah bagian** |

Urutan bagian di halaman diatur dengan tombol **Naik/Turun** atau **Urutkan** (geser); sakelar **Tampil**
di tabel bagian menyembunyikan bagian tanpa menghapus.

### 3.2 Halaman baru buatan admin

Tombol **Tambah halaman** membuat alamat baru `/halaman/<slug>` (versi Inggris `/en/halaman/<slug>`).
Halaman **Belum terbit** tidak bisa dibuka pengunjung (404). Halaman bawaan situs (Beranda, Tentang Kami,
Manajemen, Tim Ahli, Portofolio, Layanan, Blog & Artikel, Hubungi Kami) tidak bisa dihapus dan alamatnya tetap.

## 4. Menu **Menu** (`/admin/menu`)

| Teks / gambar di website | Diubah di |
|---|---|
| Semua label menu header & footer (ID/EN), tautan halaman atau URL, induk/submenu, urutan, tampil/sembunyi | Menu → tambah/ubah item |

## 5. Menu lain yang mengisi teks & gambar website

| Teks / gambar di website | Menu admin |
|---|---|
| Isi artikel & blog: judul, ringkasan, isi tulisan, sampul, tipe (Artikel/Blog), status, tanggal terbit, Meta title & Meta description | **Artikel & Blog** (`/admin/artikel`) |
| Nama kategori & nama pendek kategori (filter di Blog) | **Kategori** (`/admin/kategori`) |
| Data orang: nama, jabatan ID/EN, foto, bio/deskripsi, urutan, tampil | **Data Orang** (`/admin/data-orang`) |
| Penempatan orang di Manajemen / Tim Ahli / Bersertifikat: tingkat, urutan, tampil, keterangan | **Manajemen**, **Tim Ahli**, **Bersertifikat** |
| Sertifikat: judul/kategori, penerbit, gambar sertifikat, urutan, tampil | **Sertifikat** (`/admin/sertifikat`) |
| Mitra: nama, logo, tautan website, urutan, tampil | **Mitra** (`/admin/mitra`) |
| Layanan: judul, slug, deskripsi singkat, poin fitur bernomor, gambar opsional (pengganti ikon bawaan), sakelar Tampil & Tampil di footer, urutan | **Layanan** (`/admin/layanan`) |
| Portofolio — info proyek: judul, slug, kategori, ringkasan, klien, lokasi, kapasitas, tahun, sampul, status Draf/Terbit, proyek unggulan, urutan | **Portofolio** (`/admin/portofolio`) |
| Portofolio — isi proyek: blok teks, daftar poin, langkah proses, tabel perbandingan (2 kolom + grup baris), dan gambar (urutan blok bisa digeser) | **Portofolio** → Ubah proyek → **Blok konten** |
| Portofolio — galeri foto: gambar, keterangan opsional, urutan | **Portofolio** → Ubah proyek → **Galeri** |

## Bukan konten (memang tidak diubah dari admin)

Hal-hal berikut melekat pada desain/kode dan bukan teks atau gambar isi website:

- **Ikon SVG**: ikon logo/brand, ikon menu, panah, ikon kartu kontak, ikon kartu Tentang Kami (pilihan
  ikonnya diatur di form, bentuk gambarnya ada di kode), ikon bawaan 5 layanan lama (bisa diganti gambar
  lewat menu Layanan), ikon media sosial.
- **Tampilan & animasi CSS**: warna, jarak, bayangan, animasi muncul saat digulir, slider, efek hover.
- **Struktur & alamat bawaan**: alamat tetap 8 halaman bawaan situs (`/`, `/tentang-kami`, `/manajemen`,
  `/tim-ahli`, `/portofolio`, `/layanan`, `/blog`, `/hubungi-kami`) dan alamat `/halaman/<slug>` untuk
  halaman baru.
- **Alamat surel pengirim notifikasi & pengaturan teknis server** (`.env`).
- **Teks di panel admin Filament**: label tombol Simpan/Batal, pesan validasi form, teks bantuan, notifikasi —
  dilihat pengelola, tidak pernah tampil di website.
- **Tahun hak cipta**: dihitung otomatis dari tahun berjalan.
