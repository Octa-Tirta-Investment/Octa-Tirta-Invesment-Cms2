# PRD: Dashboard Admin (CMS) Website PT. Octa Tirta Investment

Versi 1.0 · 17 Desember 2026 · Status: draf untuk disetujui

## 1. Latar Belakang
Website https://octatirtainvestment.com/ saat ini berupa file `.html` statis di shared hosting (cPanel). Setiap perubahan mitra, manajemen, artikel, atau teks harus lewat kode.

## 2. Tujuan
1. Semua konten website bisa ditambah, diubah, disembunyikan, diurutkan, dan dihapus dari dashboard admin.
2. Tampilan publik tetap sama dengan website sekarang.
3. Admin non-teknis bisa memakainya tanpa bantuan programmer.
4. Konten dwibahasa (ID dan EN) dikelola dari satu form.

### Ukuran keberhasilan
- 100% elemen pada tabel inventaris (bagian 4) bisa diubah dari admin.
- Admin bisa menambah mitra baru dan menerbitkan artikel tanpa menyentuh kode.
- Perubahan yang disimpan langsung tampil setelah halaman publik dimuat ulang.

## 3. Pengguna
| Peran | Kebutuhan | Hak akses |
|---|---|---|
| Super Admin | Mengatur seluruh website dan akun | Semua menu, termasuk Pengguna, Pengaturan, Log, hapus permanen |
| Editor | Mengisi dan memperbarui konten | Konten saja (mitra, orang, artikel, layanan, portofolio, halaman) |
| Pengunjung | Membaca informasi dan menghubungi perusahaan | Website publik |

## 4. Inventaris Website Saat Ini
| Halaman | File | Isi | Dikelola di admin lewat |
|---|---|---|---|
| Beranda | `index.html` | Hero video, teks kecil, judul, deskripsi, 2 tombol | Halaman > Beranda |
| Beranda | `index.html` | Teks "Portofolio" (RO dan standar WHO, Codex, FDA, SNI, BPOM RI) | Halaman > Beranda |
| Beranda | `index.html` | Profesional bersertifikasi: 2 orang, 4 gambar sertifikat (PPPA, AMDAL) dengan lightbox | Bersertifikat, Sertifikat |
| Beranda | `index.html` | Mitra Kami: 12 logo | Mitra |
| Tentang Kami | `tentang.html` | Profil, Manajemen (teks), Misi, Etika Kerja, Inovasi, Keberlanjutan | Halaman > Tentang Kami |
| Manajemen | `Manajemen.html` | 5 orang: foto, nama, jabatan | Manajemen |
| Tim Ahli | `tim_ahli.html` | 3 orang: foto, nama, pendidikan | Tim Ahli |
| Portofolio | `portofolio.html` | Proyek SWRO: deskripsi, prinsip kerja, keuntungan, proses, tabel SWRO vs BWRO, gambar | Portofolio |
| Layanan | `layanan.html` | 5 layanan (WTP/STP/WWTP, IPAL, Maintenance, Reverse Osmosis, Perizinan) | Layanan |
| Blog & Artikel | `blog.html` | 1 artikel panjang statis, belum ada daftar artikel | Artikel & Blog |
| Hubungi Kami | `hubungi.html` | Kartu YouTube, WhatsApp, Email. Tanpa form dan peta | Umum & Kontak, Halaman |
| Semua halaman | | Header, menu, tombol ID/EN, footer, file audio | Menu, Pengaturan |

## 5. Temuan pada Website Sekarang (perlu keputusan pemilik)
| No | Temuan | Saran |
|---|---|---|
| 1 | Link WhatsApp `wa.me/6208151884883` masih memuat angka 0 setelah 62 | **Diputuskan** (`docs/keputusan.md` K-01): pakai `wa.me/628151884883`, lalu uji |
| 2 | Tombol "Kunjungi Channel" mengarah ke `youtube.com`, bukan channel perusahaan | Isi URL channel, atau sembunyikan |
| 3 | Ir. Wisnu Salman tertulis "Co-Founder" (Beranda, Blog) dan "Advisor" (Manajemen) | Pastikan jabatan resmi |
| 4 | Foto yang sama (`9.PNG`) bernama "Andi Indah Sari, Co-Founder" (Blog) dan "Indah Sari Pananrangi, Commissioners" (Manajemen) | Pastikan nama dan jabatan |
| 5 | Jabatan satu orang ditulis "Commissioners" (jamak) | Pertimbangkan "Commissioner" |
| 6 | Footer memuat 4 layanan, halaman Layanan memuat 5 (Perizinan tidak ada) | Footer diambil otomatis dari database |
| 7 | Satu logo mitra berteks alternatif "Partner" | Isi nama mitra sebenarnya |
| 8 | Copyright masih © 2025 | Tahun otomatis |
| 9 | File audio WhatsApp dimuat di halaman website | Konfirmasi fungsinya (musik latar?), bisa dimatikan dari admin |
| 10 | Nama file memakai spasi dan ekstensi ganda (`bg.mp4.mp4`) | File unggahan baru diberi nama acak yang aman |

## 6. Kebutuhan Fungsional
Prioritas: **P1** wajib rilis pertama, **P2** menyusul sebelum selesai, **P3** opsional.

### 6.1 Autentikasi dan akun
| ID | Kebutuhan | Prioritas |
|---|---|---|
| AUTH-1 | Login email dan password di `/admin`, dibatasi percobaannya | P1 |
| AUTH-2 | Logout dan ubah profil/password | P1 |
| AUTH-3 | Lupa password via email (SMTP cPanel) | P2 |
| AUTH-4 | Super Admin menambah, menonaktifkan akun, dan mengatur peran | P2 |
| AUTH-5 | Verifikasi dua langkah (2FA) | P3 |

### 6.2 Mitra
| ID | Kebutuhan | Prioritas |
|---|---|---|
| MTR-1 | Tambah, ubah, hapus mitra: nama, logo, URL (opsional) | P1 |
| MTR-2 | Ubah posisi dengan drag-and-drop serta tombol Naik/Turun | P1 |
| MTR-3 | Tampilkan/sembunyikan tanpa menghapus | P1 |

### 6.3 Manajemen, Tim Ahli, Bersertifikat
| ID | Kebutuhan | Prioritas |
|---|---|---|
| ORG-1 | Tambah, ubah, hapus orang: foto, nama, jabatan (ID/EN) | P1 |
| ORG-2 | Ganti foto dengan crop dan pratinjau | P1 |
| ORG-3 | Atur urutan kiri/kanan dalam satu baris (drag-and-drop, Naik/Turun) | P1 |
| ORG-4 | Atur **tingkat** (baris atas/bawah) dalam struktur: Tingkat 1 paling atas | P1 |
| ORG-5 | Satu data orang bisa tampil di beberapa bagian dengan jabatan berbeda | P1 |
| ORG-6 | Kelola sertifikat: judul, gambar, pemilik, urutan | P1 |

### 6.4 Artikel dan Blog
| ID | Kebutuhan | Prioritas |
|---|---|---|
| ART-1 | Tambah, ubah, hapus tulisan bertipe **Artikel** atau **Blog** | P1 |
| ART-2 | Editor teks kaya: heading, daftar, tautan, tabel, gambar di dalam teks | P1 |
| ART-3 | Gambar sampul, ringkasan, kategori, penulis | P1 |
| ART-4 | Status Draf/Terbit, tanggal terbit (bisa dijadwalkan) | P1 |
| ART-5 | Halaman daftar publik dengan filter tipe/kategori, pencarian, paginasi | P1 |
| ART-6 | Halaman detail dengan URL slug sendiri | P1 |
| ART-7 | Pratinjau draf sebelum terbit | P2 |

### 6.5 Layanan dan Portofolio
| ID | Kebutuhan | Prioritas |
|---|---|---|
| SVC-1 | Tambah/ubah/urutkan layanan: judul, deskripsi, poin fitur, gambar, tampil di footer | P1 |
| PRT-1 | Tambah/ubah/urutkan proyek: judul, kategori, lokasi, tahun, sampul, galeri | P1 |
| PRT-2 | Isi proyek berupa blok: teks, daftar poin, langkah proses, tabel perbandingan, galeri | P1 |
| PRT-3 | Halaman detail per proyek | P2 |

### 6.6 Halaman, menu, pengaturan
| ID | Kebutuhan | Prioritas |
|---|---|---|
| PG-1 | Ubah teks, gambar, video, tombol pada setiap bagian halaman | P1 |
| PG-2 | Urutkan dan sembunyikan bagian halaman | P2 |
| PG-3 | Buat halaman baru dari jenis blok yang tersedia | P3 |
| NAV-1 | Kelola menu header/footer dan submenu | P2 |
| SET-1 | Nama perusahaan, logo, favicon, tagline, alamat, email, telepon, WhatsApp, YouTube | P1 |
| SET-2 | Ganti/matikan audio latar | P2 |
| SET-3 | Judul dan deskripsi SEO per halaman dan artikel | P2 |

### 6.7 Umum
| ID | Kebutuhan | Prioritas |
|---|---|---|
| GEN-1 | Semua teks publik punya isian ID dan EN. Jika EN kosong, tampil ID | P1 |
| GEN-2 | Hapus = masuk Sampah, bisa dipulihkan | P2 |
| GEN-3 | Log aktivitas: siapa mengubah apa dan kapan | P3 |
| GEN-4 | Dashboard ringkas: jumlah mitra, orang, artikel terbit/draf, perubahan terakhir | P2 |

## 7. Kebutuhan Non-Fungsional
- **Kompatibilitas hosting:** berjalan di cPanel dengan PHP 8.3+ dan MySQL/MariaDB, tanpa Node.js atau worker di server.
- **Keamanan:** HTTPS, CSRF, password di-hash, pembatasan login, sanitasi HTML, validasi unggahan.
- **Unggahan:** gambar JPG/PNG/WebP maks 50 MB, video MP4 maks 20 MB, audio MP3/M4A/MPEG maks 10 MB. Server PHP perlu `upload_max_filesize=64M` dan `post_max_size=80M`. SVG dari admin ditolak. Foto orang langsung diunggah tanpa dipotong paksa (alat potong opsional; rasio 4:5 hanya disarankan).
- **Performa:** gambar diperkecil saat unggah (lebar maks 1920 px), lazy-load di halaman publik.
- **Responsif:** publik dan admin nyaman di HP, tablet, desktop.
- **SEO:** URL lama `.html` dialihkan 301 ke URL baru, `sitemap.xml`, meta per halaman.
- **Backup:** database dan folder `uploads` dicadangkan rutin.

## 8. Solusi Teknis yang Disarankan
Laravel 13 + Filament 5 (panel admin) + MySQL. Alasan: CRUD, unggah gambar, drag-and-drop, editor teks, dan login sudah tersedia, sehingga kode buatan sendiri lebih sedikit. Halaman publik memakai Blade dengan HTML/CSS lama.

## 9. Pertanyaan Terbuka
1. Keputusan atas temuan 1 sampai 9 — dicatat di `docs/keputusan.md`. Temuan 1 sudah diputuskan (WhatsApp `628151884883`); temuan 2 sampai 9 belum dijawab.
2. Apakah versi PHP di cPanel bisa dipilih 8.3 atau lebih baru?
3. Apakah ada akses Terminal/SSH di cPanel?
4. Siapa saja yang akan menjadi Super Admin dan Editor?
5. Apakah versi EN sudah ada teksnya, atau perlu diterjemahkan?
