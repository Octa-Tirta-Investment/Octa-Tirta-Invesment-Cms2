# Progress Tahap

Daftar tahap sesuai `docs/scope.md` §3 dan `docs/prompt-opencode.md`. Diperbarui setiap akhir tahap
(`AGENTS.md` langkah 5). Status: `Belum` · `Sedang jalan` · `Selesai` · `Tertahan`.

Terakhir diperbarui: 29 Desember 2026 (Tahap 7A–7G dan Tahap 8 persiapan deploy selesai)

| Tahap | Isi | Hasil yang bisa dicek | Status |
|---|---|---|---|
| 0. Audit | Baca source lama | `docs/audit-legacy.md` | **Selesai** |
| 0B. Keputusan | Catat keputusan pemilik | `docs/keputusan.md` | **Sebagian** — no. 2–7 belum dijawab |
| 1. Fondasi | Laravel 13, Filament 5, login, peran | Bisa masuk `/admin` | **Selesai** (lihat catatan B) |
| 2. Data | Migrasi, model, seeder dari website lama | Data awal terisi | **Selesai** (lihat catatan di bawah) |
| 3. Publik | Halaman Blade dari database, ID/EN, redirect | Tampilan sama dengan website lama | **Selesai** — Beranda, Tentang Kami, Manajemen, Tim Ahli, Layanan, Portofolio & detail proyek, Blog & detail, Hubungi Kami, halaman buatan admin |
| 4. Mitra & Orang | Mitra, manajemen, tim ahli, sertifikat | Tambah dan urutkan berfungsi | **Selesai** — 4A Mitra, 4B Data Orang + Manajemen/Tim Ahli/Bersertifikat + Sertifikat |
| 5. Artikel & Blog | CRUD, daftar, detail | Artikel bisa terbit | **Selesai** (ART-1 s.d. ART-7) |
| 6. Konten lain | Halaman, layanan, portofolio, menu, pengaturan | Semua teks bisa diubah | **Selesai** — 6A Menu & Umum/Kontak; 6B Halaman, Tentang Kami & Teks Website; 6C Layanan & Portofolio |
| 7. Pengamanan | Pengguna, sampah, log, SEO, tes | Tes lulus | **Selesai** — 7A Pengguna & hak akses; 7B Sampah semua modul, log aktivitas, dashboard, sitemap.xml, halaman 403/404, keamanan unggah & optimasi |
| 7C. Pindah & rapi | Salin CMS ke `octa-cms/`, salin legacy, rapikan file & dokumen | Tes tetap lulus, `jalankan.bat` | **Selesai** |
| 7D. Perbaikan bug MariaDB | Quoting `key`/`location`, tes ganda SQLite + MariaDB, tes semua halaman admin/publik | `phpunit.mariadb.xml`, tes 293 lulus di dua database | **Selesai** |
| 7E. Perbaikan unggah foto | Foto langsung tersimpan (tanpa potong paksa), batas 50 MB, URL unggah relatif, teks bantuan, batas PHP 64M/80M | Tes baru + uji browser semua alur unggah | **Selesai** |
| 7F. Brand panel admin | Nama lengkap perusahaan dari Pengaturan + logo ikon hijau | Tampil di halaman login, sidebar, dan judul tab | **Selesai** |
| 7G. Warna dashboard | Kartu, panel, tabel, dan pintasan mengikuti tema terang/gelap Filament | Tidak ada kotak putih terang di mode gelap | **Selesai** |
| 8. Deploy | Paket deploy, dump SQL, panduan cPanel, uji folder salinan, konfigurasi Railway (Dockerfile + start.sh + volume uploads), deploy live | `octa-cms-siap-deploy.zip`, `octa_cms.sql`, `docs/deploy.md`, `docs/deploy-railway.md`, `Dockerfile`, `start.sh`, https://octa-cms-production.up.railway.app | **Selesai** — live di Railway; paket cPanel tetap siap |

## Yang sudah dikerjakan

- **Tahap 0** — audit root repo (`index.html` … `hubungi.html`, `blog`, `Images/`) dan 4 dokumen.
  Laporan tersimpan di `docs/audit-legacy.md`.
- **Tahap 0B (sebagian)** — `docs/keputusan.md` dibuat. Keputusan no. 1 (WhatsApp `628151884883`) dicatat
  dan `docs/prd.md` + `docs/database.md` sudah disesuaikan. No. 2–7 masih `[..]`.
- **Tahap 1** — Laravel 13.48 + Filament 5.12.6 di folder proyek, panel `/admin`, MySQL + locale `id` +
  timezone `Asia/Jakarta`, disk `uploads` (root `public/uploads`, default Filament), tabel `users` dengan
  `role`, `is_active`, `last_login_at`, model `User` implements `FilamentUser`, halaman profil + lupa password
  (mail `log`), seeder Super Admin dari `ADMIN_EMAIL`/`ADMIN_PASSWORD`, warna utama `#1E4B33`,
  `laravel/boost` dev. Tes: **21 lulus, 66 assertion** (`php artisan test`, SQLite in-memory).
  `php artisan vendor/bin/pint --test` bersih.
- **Tahap 2** — 14 tabel baru, 14 model + 14 factory, trait `HasTranslations` (`$model->t('kolom')`),
  file data di `database/seeders/data/` (10 file), 9 seeder data, `App\Support\LegacyMedia` (salin media
  ke disk `uploads` dengan nama aman tetap). Tes: **34 lulus, 109 assertion**. `migrate --seed` dijalankan
  dua kali pada database SQLite segar: jumlah data tetap. Bukti lengkap ada di laporan Tahap 2.
- **Tahap 3 (Beranda saja, sesuai permintaan)** — 1 layout bersama `resources/views/layouts/public.blade.php`
  (navbar, menu HP, footer, audio, CSS/JS lama apa adanya), halaman `resources/views/public/home.blade.php`
  (hero slider 3 slide, PORTOFOLIO, 4 kartu orang/sertifikat + lightbox, 12 logo mitra), semua teks/menu/
  footer/hak cipta (tahun otomatis) dari database.
  Pendukung: `app/Support/Urls.php` (daftar path 8 halaman + redirect 301), `app/Support/SiteChrome.php`
  (composer layout), `app/Http/Controllers/PublicPageController.php`, middleware `SetLocale`,
  `routes/web.php` (rute `/` + `/en` dan 8 redirect 301), `lang/id.json` & `lang/en.json`.
  Tes: **41 lulus, 164 assertion** (8 tes baru di `tests/Feature/PublicSiteTest.php`). `pint --test` bersih.
  Screenshot Playwright lebar 1920 & 390 ada di `docs/screenshot/`; laporan perbandingan di
  `docs/perbedaan-tampilan.md` (selisih piksel 0,099% di 1920 dan 0,185% di 390 — semua terjelaskan).
  Halaman lain (Tentang Kami, Manajemen, Tim Ahli, Portofolio, Layanan, Blog, Hubungi Kami) menunggu
  persetujuan pemilik atas Beranda.
- **Tahap 4A (Mitra)** — resource Filament `Mitra` di `/admin/mitra` (label Indonesia):
  kolom daftar Logo, Nama, toggle **Tampil**; form Nama (wajib), Logo (wajib, JPG/PNG/WebP maks 2 MB,
  pratinjau, nama file acak di `uploads/partners/`), URL (opsional), toggle Tampil; urut dengan
  **drag-and-drop** (tombol **Urutkan** / “Selesai mengurutkan”) + aksi **Naik** dan **Turun** di tiap baris;
  data baru otomatis masuk urutan terakhir; hapus dengan konfirmasi masuk sampah, filter **Sampah**
  (Tanpa sampah / Dengan sampah / Hanya sampah), **Pulihkan**, hapus permanen; pencarian nama;
  halaman kosong berisi ajakan “Tambah mitra”.
  Beranda publik memakai `Partner::visible()->ordered()`; kalau logo cuma 1, kartu ditengahkan lewat kelas
  `mitra-container-single` (CSS tambahan kecil di `resources/views/public/partials/css-tambahan.blade.php`,
  CSS lama tidak diubah) — 12 dan 30 logo tetap seperti desain lama.
  Tes: **53 lulus, 273 assertion** (12 tes baru di `tests/Feature/Admin/PartnerResourceTest.php`:
  tambah + urutan terakhir, nama/logo wajib, >2 MB ditolak, SVG & PHP ditolak, URL salah ditolak, edit,
  toggle Tampil, Naik/Turun, drag-and-drop `reorderTable`, hapus + Sampah + Pulihkan, Beranda 1/12/30 logo).
  `pint --test` bersih (100 file).
  Diuji juga langsung di browser (Playwright, 0 error console): tambah mitra + unggah logo → tampil di
  Beranda (gambar HTTP 200) → toggle mati → hilang → hapus (modal konfirmasi) → masuk Sampah → Pulihkan →
  tampil lagi; drag-and-drop di browser sungguhan mengubah `sort_order`. Data uji sudah dihapus lagi
  (kembali 12 mitra). Screenshot: `docs/screenshot/admin-mitra-*.png` dan `beranda-mitra-{1,30}-logo-*.png`.
- **Tahap 4B (Data Orang, Manajemen, Tim Ahli, Bersertifikat, Sertifikat)** — lima menu baru di grup
  **Perusahaan** (urutan: Data Orang → Manajemen → Tim Ahli → Bersertifikat → Sertifikat → Mitra):
  - **Data Orang** `/admin/data-orang`: nama, foto dengan alat potong rasio 4:5 (800×1000 px),
    posisi potong foto (tengah/atas), pendidikan ID/EN, bio ID/EN; kolom “Dipakai di” menunjukkan
    posisi orang itu. Orang yang masih punya posisi **tidak bisa dihapus** — muncul pesan merah:
    “Nama masih punya posisi di Manajemen, …. Hapus posisinya dulu lewat menu tersebut, …”.
  - **Manajemen** `/admin/manajemen`, **Tim Ahli** `/admin/tim-ahli`, **Bersertifikat** `/admin/bersertifikat`:
    satu tabel `person_placements` dipisah kolom `group`. Form: pilih Orang (bisa juga buat orang baru
    lewat tombol + di pilihan Orang — nama + foto), ubah Nama orang & Foto orang langsung dari form ini
    (berlaku di semua bagian website), Jabatan ID/EN, **Tingkat 1–5**, Foto khusus (opsional), toggle
    Tampil. Satu orang hanya bisa muncul sekali di tiap bagian.
  - **Urutan**: daftar diurutkan Tingkat lalu `sort_order`; tombol **Urutkan** (drag-and-drop) **hanya
    muncul setelah filter “Tingkat” dipilih** (supaya geser tidak menyeberang tingkat); aksi **Naik/Turun**
    menukar posisi di dalam tingkat yang sama; **Naik tingkat/Turun tingkat** memindahkan orang ke urutan
    terakhir tingkat tujuan dan merapikan nomor tingkat asalnya; data baru masuk urutan terakhir.
  - **Sertifikat** `/admin/sertifikat`: judul ID/EN, kategori (saran PPPA/AMDAL), gambar wajib
    (JPG/PNG/WebP maks 2 MB, nama acak `uploads/certificates/`), pemilik (opsional dari Data Orang),
    toggle Tampil, urutan (drag-and-drop + Naik/Turun), Sampah/Pulihkan, hapus permanen.
  - **Publik** `/manajemen` & `/tim-ahli` (+ `/en/…`): hero dari bagian `people_list` halaman itu, satu
    baris per tingkat, **terpusat**, turun baris di HP; CSS team-card lama disalin dari `Manajemen.html` /
    `tim_ahli.html` ke `resources/views/public/partials/css-team.blade.php` (CSS lama lain tidak diubah).
    Beranda: kartu sertifikat tetap seperti lama (lightbox `openModal`, `modalImage1/2` utuh) dan kategori
    yang isinya lebih dari 2 sertifikat otomatis dipecah jadi beberapa baris kartu supaya tidak hilang.
  - **Tes**: **95 lulus, 594 assertion** — tes baru `tests/Feature/Admin/PersonResourceTest.php` (7),
    `tests/Feature/Admin/PlacementResourceTest.php` (16), `tests/Feature/Admin/CertificateResourceTest.php` (9),
    `tests/Feature/PublicPeopleTest.php` (9). Termasuk tes “urutan & tingkat yang diubah admin muncul di
    halaman publik” (Naik/Turun, Naik/Turun tingkat, drag `reorderTable` setelah filter Tingkat, isolasi
    antar group — edit lewat `/admin/tim-ahli/{id}` untuk data Manajemen = 404) dan “ganti nama orang
    berlaku di semua bagian” (dari form penempatan maupun Data Orang → `/manajemen`, `/tim-ahli`, Beranda).
    `pint --test` bersih (138 file).
  - **Diuji di browser** (Playwright, 0 error console/404): hapus orang yang masih punya posisi → ditolak
    dengan pesan; filter Tingkat → tombol Urutkan muncul, geser baris mengubah `sort_order`, tombol Turun
    mengembalikan urutan; buat orang baru lewat tombol + di form Tim Ahli (foto dipotong otomatis 4:5 di
    alat potong → tersimpan `uploads/people/<acak>.png`), Tingkat 2 → `/tim-ahli` menampilkan 2 baris
    (3 kartu + 1 kartu terpusat); ganti nama di Data Orang → berubah di `/tim-ahli` & `/en/tim-ahli`;
    Naik tingkat → `level 1, sort_order 4` dan baris tingkat 2 hilang; Turun tingkat → `level 2, sort_order 1`;
    lalu hapus penempatan → hapus orang (berhasil) → hapus permanen. Data uji sudah dibersihkan (8 orang,
    10 penempatan, folder `uploads/people` kosong dihapus). Screenshot: `docs/screenshot/admin-{orang,
    manajemen,tim-ahli,bersertifikat,sertifikat}-*.png`, `admin-*-orang-baru-modal-1440.png`,
    `tim-ahli-baru-2tingkat-{1920,390}.png`.
  - **Perbandingan tampilan dengan website lama** (`manajemen-{lama,baru}-{1920,390}.png`,
    `tim-ahli-{lama,baru}-{1920,390}.png`): Tim Ahli beda 0,126% (1920) & 0,089% (390); Manajemen 390
    beda 0,064%. Sisa beda semuanya terjelaskan: (1) ikon panah menu “Manajemen” kini tampil (bug JS lama),
    (2) baris kedua Manajemen (2 kartu dari 5 orang) **terpusat** sesuai design-brief — di website lama
    menempel kiri, (3) teks footer “Instalasi WTP, STP, WWTP” memakai satu ejaan untuk semua halaman (di
    halaman lama Manajemen/Tim Ahli tertulis “STP,WWTP” tanpa spasi), (4) tahun hak cipta 2026, (5) garis
    bawah judul halaman tim disamakan dengan halaman tim lama (60 px, turun 2 px) — sudah ditambahkan di
    `css-team`, (6) foto Ignatius Nicodemus di Manajemen memakai `object-top` seperti halaman lama lewat
    kolom baru `people.photo_position`.
- **Tahap 5 (Artikel & Blog, ART-1 s.d. ART-7)** — dua menu baru di grup **Konten**:
  - **Kategori** `/admin/kategori`: nama ID | EN, slug otomatis dari nama Indonesia (unik, bisa diedit),
    urutan (drag-and-drop + Naik/Turun), jumlah tulisan per kategori, hapus dengan konfirmasi (tulisan yang
    kategorinya dihapus jadi tanpa kategori).
  - **Artikel & Blog** `/admin/artikel`: tipe **Artikel/Blog**, judul + ringkasan + isi + meta SEO dalam
    tab **Indonesia | English**, sampul (disarankan 1200×675, JPG/PNG/WebP maks 2 MB, nama acak
    `uploads/posts/`), kategori (pilih atau buat baru dari form), penulis opsional, status **Draf/Terbit**,
    **tanggal terbit** (kosong saat Terbit = terbit sekarang; diisi masa depan = **Terjadwal**, tanpa cron).
    Tabel: sampul, judul (ID + EN), tipe, kategori, status berwarna (Draf / Terjadwal / Terbit), tanggal
    terbit, aksi **Pratinjau** (buka tab baru) · Ubah · Hapus; filter Tipe, Status, Kategori, **Sampah**;
    pencarian judul ID/EN; hapus masuk Sampah → Pulihkan → Hapus permanen.
  - **Rich editor** (Filament RichEditor) untuk isi: judul **H2/H3**, daftar bullet & bernomor, **tautan**,
    **tabel**, **gambar** (disk `uploads`, folder `posts`, JPG/PNG/WebP maks 2 MB, nama acak, alamat
    disimpan relatif `/uploads/posts/...` supaya tidak rusak saat ganti domain), juga tebal/miring/kutipan/
    blok kode/batalkan-kembalikan. Gambar di dalam isi memakai aksi “Lampirkan berkas” + teks alternatif.
  - **Slug**: otomatis dari judul Indonesia (huruf kecil, tanda hubung), dijamin unik (`-2`, `-3`, data
    Sampah ikut dihitung), bisa diedit manual; **draf** masih ikut berubah saat judul diubah, tetapi
    setelah **Terbit** slug tidak berubah sendiri lagi (masih boleh diganti manual — ada peringatan di
    teks bantuan).
  - **Sanitasi HTML** (`App\Support\PostContent::render`): memakai `symfony/html-sanitizer` (sudah ikut
    terpasang lewat Filament, tanpa paket baru) dengan daftar putih — heading, paragraf, daftar, tautan,
    tabel (termasuk `colspan/rowspan`), gambar, kutipan, kode — sementara `script`, `iframe`, atribut `on*`,
    `javascript:` dan gambar `data:` dibuang. Sanitasi dijalankan **saat ditampilkan**, HTML asli di database
    tidak diubah. Tabel dibungkus `<div class="post-table">` supaya bisa digeser ke samping di HP.
  - **Pratinjau**: `/blog/{slug}/pratinjau` (+ `/en/...`) hanya untuk admin yang sedang login (tamu / akun
    nonaktif dapat 404). Halaman pratinjau memberi banner kuning “Pratinjau — tulisan ini belum terbit”,
    status, tautan “ubah di admin”, dan `<meta name="robots" content="noindex, nofollow">`.
  - **Publik `/blog` (+ `/en/blog`)** — CSS/JS baru di partial terpisah `public/partials/css-blog.blade.php`
    (CSS lama tidak disentuh): hero dari bagian `post_list`, **tab Semua/Artikel/Blog** (dengan jumlah),
    **kotak cari**, **chip filter kategori** (dari tabel `categories`, berurutan), **grid kartu 3 kolom /
    1 kolom HP** (sampul 16:9, badge tipe, judul, ringkasan — kalau kosong diambil dari awal isi, dipotong
    di batas kata, tanggal Bahasa Indonesia, penulis, “Baca selengkapnya”), **paginasi 9 kartu**
    (`?tipe=&kategori=&cari=&page=`), **tampilan kosong** (“Belum ada tulisan” / “Tulisan tidak ditemukan”
    + “Hapus filter”), dan bagian **CO-FOUNDERS** tetap di bawah daftar seperti halaman lama.
  - **Publik `/blog/{slug}` (+ `/en/...`)**: sampul, judul, tanggal, penulis, kategori, isi lebar baca
    720 px dengan gaya `.post-isi`, **meta SEO** (`<title>` dari meta judul → judul + nama perusahaan,
    `<meta name="description">` dari meta deskripsi → ringkasan → awal isi, `og:title/description/url/image`,
    canonical), dan **artikel terkait** maks 3 (kategori sama dulu, lalu terbit terbaru; tanpa diri sendiri,
    tanpa draf/terjadwal). Layout publik mendapat `@yield('meta')` di `<head>` (tidak mengubah tampilan).
  - **Artikel lama**: kedua artikel (`/blog/artikel-pembahasan-holistik`, `/blog/bahaya-timbal-dan-klorin-dalam-air`)
    sekarang punya halaman detail sendiri dengan sampul & paragraf utuh; `/blog` hanya berisi kartu daftar.
    `/blog.html` lama sudah 301 ke `/blog`.
  - **Draf & terjadwal tidak bisa dibuka publik**: scope `Post::published()` (status Terbit + tanggal ≤ sekarang)
    dipakai di daftar, pencarian, filter/kategori, hitungan tab, artikel terkait, dan detail (`404` untuk draf
    maupun terjadwal, juga lewat `/en/...`).
  - **Tes**: **143 lulus, 953 assertion** — tes baru `tests/Feature/Admin/CategoryResourceTest.php` (9),
    `tests/Feature/Admin/PostResourceTest.php` (19), `tests/Feature/PublicBlogTest.php` (21). Isinya antara lain:
    draf & terjadwal tidak muncul di `/blog`, tidak bisa dibuka lewat URL langsung, tidak muncul di pencarian
    (termasuk kata yang hanya ada di isi tulisan); slug unik, bisa diedit, draf ikut judul, **setelah terbit
    slug tetap**; jadwal terbit; sampul >2 MB/SVG/PHP ditolak; isi tersanitasi tanpa membuang heading/daftar/
    tautan/tabel/gambar; meta SEO + og; artikel terkait maks 3; pratinjau hanya admin; artikel lama utuh di
    detail; paginasi 9 mempertahankan filter. `pint --test` bersih.
  - **Diuji di browser** (Playwright, 0 error): buat kategori di `/admin/kategori` (slug otomatis) → tulis
    artikel di `/admin/artikel/create` dengan editor (judul H2, daftar, tabel, tautan, gambar + teks
    alternatif, sampul, kategori, dua bahasa) → simpan sebagai **Terjadwal** → cek `/blog` & `/blog?cari=`
    tidak menampilkannya, `/blog/{slug}` **404**, pratinjau admin **200** dengan banner, tamu **404** → ubah
    judul di halaman edit (slug tidak berubah) & tanggal terbit ke kemarin → terbit di `/blog` (3 kartu),
    detail 200, tab Blog kosong, filter kategori 1 kartu, pencarian “Timbal” 1 kartu. Lalu data uji dihapus
    lewat admin (masuk Sampah → hapus permanen; kategori uji dihapus; folder `uploads/posts` dikosongkan):
    kembali **2 tulisan terbit, 0 kategori**. Screenshot: `docs/screenshot/blog-{lama,baru}-{1920,390}.png`,
    `blog-detail-baru-{1920,390}.png`, `admin-artikel-{1440,edit-1440,create-1440}.png`,
    `admin-kategori-{1440,tambah-1440}.png`, `pratinjau-artikel-1440.png`.
  - **Catatan tampilan**: `/blog` sekarang halaman daftar (kartu) sesuai design-brief, bukan lagi dua artikel
    penuh ditumpuk seperti `blog.html` lama — isi lengkap pindah ke halaman detail. Bagian CO-FOUNDERS tetap.
    Di HP, judul besar hero memakai CSS lama (hampir penuh lebar layar) — sama seperti halaman lama.
- **Tahap 6A (Pengaturan & Menu — SET-1, SET-2, NAV-1)** — dua menu di grup **Pengaturan**:
  - **Umum & Kontak** (`/admin/pengaturan-umum`): satu halaman, satu tombol **Simpan**, empat bagian:
    **Identitas** (nama perusahaan ID/EN, tagline header ID/EN, tagline footer ID/EN, **logo**, **favicon**,
    teks hak cipta ID/EN), **Kontak** (alamat ID/EN, email, telepon yang ditampilkan, **nomor WhatsApp**,
    **URL YouTube** opsional), **Audio latar** (unggah MP3/M4A/MPEG maks 10 MB nama acak di
    `uploads/audio/`, sakelar **Putar audio latar**).
  - **Normalisasi WhatsApp** (`App\Support\Contacts::normalizeWhatsApp`): `0815-188-4883`,
    `+62 815 188 4883`, `0815 188 4883`, `628151884883` semuanya disimpan `628151884883`; nomor tidak
    valid (terlalu pendek, telepon rumah `021…`, huruf) ditolak dengan pesan yang jelas. `wa.me/…` di footer,
    halaman Hubungi Kami, dan pengaturan memakai nomor ternormalisasi (juga kalau isi database masih format
    lokal). Tes: `tests/Unit/ContactsTest.php` (5 tes).
  - **YouTube kosong = tombol/kartu disembunyikan**: kartu YouTube di halaman Hubungi Kami tidak dibuat
    bila `youtube_url` kosong (WhatsApp & Email tetap tampil).
  - **Menu** (`/admin/menu`) untuk menu **header** dan **footer**: lokasi Header/Footer, **Label ID \| EN**
    (ID wajib), tautan **Halaman dari database** atau **URL bebas** (salah satu wajib; alamat `.html` lama
    seperti `layanan.html` tetap boleh dan dialihkan ke alamat baru), **Induk (opsional)** hanya dari menu
    utama satu lokasi yang sama — **submenu hanya satu tingkat** (item yang sudah punya anak tidak bisa
    dijadikan submenu, divalidasi di server), toggle **Tampil**. Item baru otomatis masuk paling akhir di
    kelompoknya. Urutan: **Naik/Turun** per kelompok saudara, atau **Urutkan** (geser) yang aktif setelah
    filter **Lokasi** dan **Kedudukan** (Menu utama / submenu tertentu) dipilih. Tabel: Label (ID + EN),
    Lokasi (badge), Induk, Tautan, Urutan, Tampil; filter Lokasi & Kedudukan; cari label; hapus dengan
    konfirmasi (submenu ikut terhapus, disebut di dialog). Menu header lebih dulu di tabel lalu footer.
  - **Halaman publik baru: Hubungi Kami** `/hubungi-kami` (+ `/en/hubungi-kami`) dari `hubungi.html` lama —
    CSS kartu kontak disalin ke partial baru `public/partials/css-contact.blade.php`; judul & teks tombol dari
    data bagian `contact_cards` (ID/EN), tetapi **tautan & detail kontak dari Pengaturan**: YouTube (hilang bila
    kosong), WhatsApp `https://wa.me/<nomor 62…>` + `phone_display`, Email (Gmail compose seperti lama) +
    alamat email. `/hubungi.html` lama sudah 301.
  - **Menu HP generik**: `layouts/public.blade.php` + `layouts/partials/js-mobile` sekarang memakai kelas
    `.mobile-sub-toggle`/`.mobile-sub`/`.mobile-sub-arrow` (bukan id tetap `btn-mana-mobile`), jadi **semua**
    menu header yang punya submenu bisa dibuka/ditutup di HP dan tinggi menu menyesuaikan saat submenu
    terbuka. Submenu di footer (bila admin menambahkannya) tampil sebagai tautan kecil di bawah induknya;
    tanpa submenu markup footer tetap sama seperti lama.
  - **Tes**: **182 lulus, 1318 assertion** (+39 tes baru) — `tests/Unit/ContactsTest.php` (5),
    `tests/Feature/Admin/UmumKontakTest.php` (11), `tests/Feature/Admin/MenuResourceTest.php` (15),
    `tests/Feature/PublicContactTest.php` (8). Isinya antara lain: ubah kontak sekali → header, footer, dan
    halaman Hubungi Kami ikut berubah; 4 format WhatsApp → `628151884883`; nomor invalid ditolak; email invalid
    & nama kosong ditolak; YouTube kosong menghilangkan kartu; audio MP3/M4A/MPEG diterima dengan nama acak,
    >10 MB/non-audio/PHP ditolak, sakelar mati menghilangkan `<audio>` di semua halaman; logo/favicon nama acak
    & SVG ditolak; mengosongkan berkas tidak menghapus berkas lama; menu: label wajib, halaman atau URL wajib,
    URL invalid & halaman tidak ada ditolak, submenu 1 tingkat, menu beranak tidak bisa jadi submenu, Naik/Turun
    per kelompok, geser hanya setelah filter Lokasi + Kedudukan, hapus induk menghapus submenu, submenu footer,
    semua submenu header bisa dibuka di HP, menu dari database ID/EN. `pint --test` bersih.
  - **Diuji di browser** (Playwright, 0 error): ubah email/telepon/WhatsApp (`+62 815 777 888` → tampil
    `62815777888` di form) → footer `/` & `/hubungi-kami` langsung ikut berubah; kosongkan YouTube → kartu
    YouTube hilang; klik × pada audio lama lalu unggah MP3 baru → tersimpan `audio/<acak>.mp3`, beranda memutar
    berkas baru, sakelar dimatikan → tag audio hilang di beranda & Hubungi Kami; tambah menu header “Karier Uji”
    (ID/EN, URL bebas) → tampil di header `/` & `/en`, dijadikan submenu Manajemen → muncul di dropdown, filter
    Lokasi+Kedudukan → tombol “Urutkan” muncul, Turun/Naik Beranda menukar urutan di `/` lalu dipulihkan, filter
    hanya Lokasi → “Urutkan” tidak muncul, hapus menu lewat dialog. Lalu **semua data uji dikembalikan**
    (pengaturan ke snapshot awal, berkas audio uji dihapus, menu uji dihapus): 13 item menu seperti semula.
    Screenshot: `docs/screenshot/hubungi-kami-{lama,baru}-{1920,390}.png`,
    `admin-pengaturan-umum-{1440,tersimpan-1440}.png`, `admin-menu-{1440,tambah-1440,filter-1440}.png`.
  - **Selisih tampilan Hubungi Kami** (1920: **0,114%**; 390: **0,093%**) — hanya tiga hal yang sudah dikenal:
    ikon panah menu Manajemen yang kini muncul (bug JS lama), ejaan layanan footer “STP, WWTP”, dan tahun hak
    cipta 2026. Selain itu identik dengan `hubungi.html`.
  - **Catatan**: halaman Pengaturan & Menu belum dibatasi untuk Super Admin saja — pembatasan peran dijadwalkan
    di Tahap 7 `scope.md`.

- **Tahap 6B (Halaman, Tentang Kami & Teks Website — PG-1, PG-2, PG-3, SET-3)** —
  - **Menu Halaman** (`/admin/halaman`, grup **Konten**): daftar 8 halaman bawaan + halaman buatan admin;
    kolom Judul (ID + EN), Alamat halaman, jumlah **Bagian**, sakelar **Terbit**, Terakhir diubah (bisa
    disembunyikan); cari judul; filter Status & Sampah. Tombol **Tambah halaman** membuat alamat baru
    `/halaman/<slug>` (Inggris `/en/halaman/<slug>`) — slug otomatis dari judul Indonesia dan dibuat unik — lalu
    langsung masuk halaman Ubah. 8 halaman bawaan tidak bisa dihapus dan alamatnya terkunci. Halaman baru bisa
    masuk Sampah, dipulihkan, dihapus permanen, dan bila belum terbit/telah dihapus pengunjung dapat 404.
  - **Bagian halaman** (di halaman Ubah tiap halaman): tabel bagian dengan badge jenis blok, ringkasan isi, sakelar
    **Tampil** (menyembunyikan bagian tanpa menghapus), **Naik/Turun** + **Urutkan** (geser baris), **Ubah**
    (jendela modal), **Hapus** ke Sampah + **Pulihkan**. Isian modal menyesuaikan jenis blok (disusun ulang
    dinamis): Hero (teks kecil, judul, deskripsi, slide gambar/video MP4 + urutan, tombol teks/tautan/gaya),
    Teks (teks kecil, judul, daftar paragraf dwibahasa, ikon kartu khusus Tentang Kami), Teks + Gambar (paragraf,
    gambar, posisi kiri/kanan, tombol opsional), blok sederhana (judul/deskripsi; grup orang tersembunyi ikut
    tersimpan), Kartu Co-Founder (nama, foto, jabatan, paragraf), Kartu kontak (judul, deskripsi, kartu
    YouTube/WhatsApp/Email). Jenis blok terkunci setelah bagian dibuat; halaman baru hanya bisa memakai blok
    **Teks** dan **Teks + Gambar**. Tautan tombol divalidasi (hanya `/…`, `https://`, `mailto:`, `tel:`, `#`,
    atau alamat `.html` lama).
  - **Video hero MP4 maks 20 MB**: batas unggah sementara Livewire di `config/livewire.php` dinaikkan menjadi
    `['required', 'file', 'max:20480']`; video disimpan di `uploads/hero-video/` dan gambar slide di
    `uploads/hero/` dengan nama acak. Selain `video/mp4`, berkas `video/x-m4v` juga diterima karena video lama
    `bg.mp4.mp4` terdeteksi sebagai `video/x-m4v` oleh PHP (Livewire menyimpannya berekstensi `.m4v`). **Pemilik
    perlu menaikkan batas unggah PHP di server/cPanel** (lihat bagian Tertahan F).
  - **Halaman publik Tentang Kami** `/tentang-kami` (+ `/en/tentang-kami`) dibangun dari 6 blok teks di database:
    hero (teks kecil, judul, paragraf) + 5 kartu berikon (ikon orang, centang, perisai, bohlam, globe). Paragraf
    blok teks dinormalisasi menjadi daftar paragraf lewat migrasi `2026_12_17_000016_normalize_rich_text_and_about_icons`
    (data di `pages.json`/seeder ikut disesuaikan); `PageSection::paragraphs()` tetap membaca bentuk lama.
    CSS kartu disalin ke partial baru `resources/views/public/partials/css-page.blade.php`; animasi fade kiri/kanan
    diaktifkan di `js-scroll`.
  - **Halaman publik buatan admin** `/halaman/{slug}` (+ `/en/…`): judul halaman + blok Teks dan Teks + Gambar
    (gambar kiri/kanan, tombol opsional). Hanya halaman terbit yang bisa dibuka; halaman bawaan tidak bisa dibuka
    lewat `/halaman/…`.
  - **Meta SEO semua halaman** lewat partial baru `layouts/partials/meta.blade.php`: meta description (bila
    diisi), canonical sesuai bahasa, `og:type`, `og:title`, `og:description`, `og:url`; judul tab otomatis
    `Judul • Nama Perusahaan` bila Meta title kosong. Halaman artikel tetap memakai meta artikelnya sendiri
    (`og:type=article`, gambar sampul, `noindex` saat pratinjau).
  - **Menu Teks Website** (`/admin/teks-website`, grup **Pengaturan**): 37 label antarmuka dalam 4 kelompok
    (Umum & navigasi, Footer, Beranda, Blog & Artikel), dwibahasa ID/EN (English kosong = pakai Indonesia),
    disimpan di tabel `settings` grup `teks` dengan kunci `teks_*`. Helper `App\Support\Teks::get()` membaca
    setting dengan cadangan nilai bawaan; label `__()` di Blade (footer, blog, kontak, beranda, orang, paginasi)
    dipindahkan ke `Teks`. Daftar lengkap teks/gambar → menu admin ada di `docs/teks-website.md`.
  - **Tes**: **215 lulus, 1667 assertion** (+33 tes baru): `tests/Feature/Admin/PageResourceTest.php` (16),
    `tests/Feature/PublicPageTest.php` (11), `tests/Feature/Admin/TeksWebsiteTest.php` (6); `SeederTest` angka
    settings diperbarui (13 + 37 teks = 50). Cakupan: daftar & jumlah bagian, tambah halaman + slug unik, hapus/
    pulihkan halaman, form kondisional tiap jenis blok, blok teks & teks+gambar + unggah gambar nama acak, jenis
    blok terkunci saat edit, hero gambar+video+tombol, video >20 MB ditolak saat unggah & non-MP4 ditolak, tautan
    tombol invalid ditolak, Naik/Turun/geser, Tampil menyembunyikan bagian di publik, hapus/pulihkan bagian,
    halaman publik ID/EN/fallback/404/meta SEO, teks website tampil & berubah di website ID/EN, fallback default.
    `pint --test` bersih (185 berkas).
  - **Diuji di browser** (Playwright, 0 error): ubah judul hero Beranda → langsung tampil di `/`; ganti video slide
    hero dengan MP4 18,3 MB (klik × pada berkas lama lalu unggah) → tersimpan `hero-video/<acak>.m4v`, beranda
    memutar berkas baru; sembunyikan bagian MISI di Tentang Kami lewat sakelar Tampil → hilang dari
    `/tentang-kami`, tampilkan lagi → muncul; ubah Teks Website (judul kolom footer “Tautan Cepat” → “Menu Uji 6B”) →
    footer beranda berubah; buat halaman baru “Karier” (Terbit otomatis `/halaman/karier`), tambah blok Teks dan
    Teks + Gambar (unggah gambar, posisi kanan, tombol “Hubungi Kami”) → `/halaman/karier` dan `/en/halaman/karier`
    tampil lengkap dengan meta SEO. **Semua data uji dikembalikan** (snapshot halaman/bagian/teks: 8 halaman,
    17 bagian, 37 teks; 43 berkas unggahan seperti semula). Server uji dijalankan dengan
    `-d upload_max_filesize=24M -d post_max_size=32M`.
  - **Selisih tampilan Tentang Kami** vs `tentang.html` lama: **0,052%** (1920 × 1749, tinggi sama) dan **0,155%**
    (390 × 2964, tinggi sama) — hanya area header (y 26–46) dan baris hak cipta/footer. Screenshot:
    `docs/screenshot/tentang-kami-{lama,baru}-{1920,390}.png`, `admin-halaman-{1440,ubah-beranda-1440,ubah-tentang-1440,tambah-1440,karier-ubah-1440}.png`,
    `admin-bagian-{hero,teks-baru,teks-gambar}-1440.png`, `admin-teks-website-1440.png`,
    `halaman-karier-{1440,390}.png`.
  - **Catatan**: halaman Layanan & Portofolio (beserta data layanan/portofolio) diselesaikan di Tahap 6C; teks
    bagian kedua halaman itu sudah bisa diubah dari Halaman.

- **Tahap 6C (Layanan & Portofolio — SVC-1, PRT-1, PRT-2, PRT-3)** —
  - **Admin Layanan** (`/admin/layanan`, grup **Konten**): daftar dengan gambar kecil, Judul (ID + EN), jumlah
    **Poin fitur**, sakelar **Tampil**, sakelar **Tampil di footer**, urutan (geser + **Naik/Turun**; layanan
    baru masuk urutan terakhir); cari + filter Tampil/footer/Sampah. Form: judul ID/EN (ID wajib), slug otomatis
    unik, deskripsi singkat ID/EN (ID wajib), repeater **Poin fitur** ID/EN (3 poin Perizinan lama tetap ada),
    gambar opsional JPG/PNG/WebP maks 2 MB dengan nama acak di `uploads/services/`, sakelar **Tampil di halaman
    Layanan** dan **Tampil di footer**. Hapus masuk Sampah; bisa dipulihkan dan dihapus permanen.
  - **Halaman publik `/layanan`** (+ `/en/layanan`): judul, teks kecil (opsional), dan deskripsi bagian dari
    bagian **Daftar layanan** di menu Halaman. Kartu mengikuti `layanan.html`: 5 layanan lama memakai ikon SVG
    bawaannya (dipetakan per slug di `Service::ICON_PATHS`), gambar yang diunggah menggantikan ikon; layanan
    yang punya poin fitur tampil selebar dua kolom dengan daftar bernomor (seperti Perizinan). CSS tambahan di
    partial baru `resources/views/public/partials/css-services.blade.php`. Footer semua halaman membaca layanan
    yang `is_visible` dan `show_in_footer` (sakelar berfungsi). Pesan kosong dapat diubah di Teks Website.
  - **Admin Portofolio** (`/admin/portofolio`, grup **Konten**): daftar dengan sampul, Judul (ID + EN), Kategori,
    badge **Status** (Draf/Terbit), Tahun, sakelar **Unggulan**, aksi **Lihat di website**, filter Status/Sampah,
    **Naik/Turun** + **Urutkan**, Sampah/Pulihkan/Hapus permanen. Form **Informasi proyek**: judul ID/EN, slug
    otomatis unik (`/portofolio/{slug}`, terkunci setelah terbit tetapi masih bisa diganti manual), kategori
    ID/EN, ringkasan ID/EN, klien, lokasi, kapasitas, tahun, sampul (nama acak di `uploads/portfolios/`), status
    Draf/Terbit, proyek unggulan. Form **Blok konten** (repeater urut bisa digeser, jenis dinamis per blok):
    **Teks** (judul opsional + isi ID/EN), **Daftar poin** (judul + poin ID/EN), **Langkah proses** (judul +
    langkah ID/EN + catatan opsional), **Tabel perbandingan** (judul, label kolom aspek, judul 2 kolom yang bisa
    diedit mis. SWRO/BWRO, grup baris dengan label aspek + nilai 2 kolom dwibahasa), dan **Gambar** (nama acak).
    **Galeri** lewat RelationManager pada `portfolio_images`: tambah/ubah/hapus gambar, keterangan ID/EN opsional,
    **Naik/Turun** + **Urutkan** (geser); 4 gambar galeri SWRO lama tetap ada. Migrasi
    `2026_12_17_000017_rapikan_blok_portofolio` menormalkan sel tabel perbandingan menjadi dwibahasa dan
    mengurutkan ulang blok SWRO agar sama dengan `portofolio.html` (gambar WWTP sebelum tabel perbandingan);
    `portfolios.json` dan Seeder ikut disesuaikan. Blok dinamis memakai pola Tahap 6B (`Grid` `blockFields`
    `isInheritable: false` + `schemaAnak(...)->fill()`).
  - **Halaman publik `/portofolio`** (+ `/en/portofolio`) menampilkan tiap proyek terbit **utuh** seperti
    `portofolio.html`: sampul, kategori, judul (menaut ke detail tanpa mengubah tata letak), ringkasan, kotak
    **Prinsip Kerja**, kotak **Keuntungan**, kartu gambar + 9 langkah proses, galeri 2 kolom setelah kartu proses,
    gambar penuh (WWTP), dan tabel perbandingan bergrup; proyek diurutkan sesuai urutan admin. **Halaman detail**
    `/portofolio/{slug}` (+ `/en/…`) menampilkan satu proyek + info proyek (klien/lokasi/kapasitas/tahun hanya bila
    diisi) + meta SEO sendiri (title, description, canonical, `og:type=article`, `og:image` sampul) + tautan
    **Kembali ke Portofolio**. Proyek **Draf**/terhapus dan slug tak dikenal → 404; versi Inggris memakai
    cadangan Indonesia bila kosong. CSS tambahan di partial baru
    `resources/views/public/partials/css-portfolio.blade.php`. Tiga label baru di **Teks Website** (pesan kosong
    Layanan, pesan kosong Portofolio, tautan kembali; total 40 label / 6 kelompok), `SeederTest` settings
    13 + 40 = 53.
  - **Tes**: **247 lulus, 2130 assertion** (+32 tes baru): `tests/Feature/Admin/ServiceResourceTest.php` (8),
    `tests/Feature/Admin/PortfolioResourceTest.php` (8), `tests/Feature/PublicServicesTest.php` (7),
    `tests/Feature/PublicPortfolioTest.php` (9). Cakupan: daftar & tambah/edit/hapus-pulihkan layanan, slug unik,
    validasi judul/deskripsi, tolak gambar >2 MB/SVG/PHP, poin fitur + gambar pada halaman publik, layanan
    tersembunyi & sakelar footer, urutan; proyek baru dengan 5 jenis blok, normalisasi blok SWRO (8 blok, 9
    langkah, 3 grup tabel), edit langkah proses & sel tabel lewat form, validasi wajib, slug unik & terkunci
    setelah terbit, galeri (tambah/ubah/naik-turun/geser/hapus), urutan & sampah proyek; halaman publik
    `/layanan` & `/portofolio` ID/EN, urutan blok + posisi galeri, detail + meta SEO, draf/terhapus/404, info
    proyek hanya bila diisi, urutan proyek & galeri, pesan kosong. `pint --test` bersih (203 berkas).
  - **Diuji di browser** (Playwright, 0 error tak terduga): ubah satu langkah proses dan satu sel tabel
    perbandingan SWRO dari admin → langsung berubah di `/portofolio` dan `/en/portofolio`; tambah layanan uji
    dengan 2 poin fitur + gambar + sakelar footer → tampil di `/layanan` ID/EN dan footer beranda; buat proyek
    uji dengan sampul, blok Teks, blok Langkah proses, lalu tambah gambar galeri → sebagai **Draf** tidak tampil
    di `/portofolio` dan detail 404; ubah ke **Terbit** → tampil di `/portofolio` dan detail ID/EN lengkap
    dengan info proyek, galeri, dan meta. **Semua data uji dikembalikan** (snapshot database: 5 layanan,
    1 portofolio, 4 gambar galeri, 8 halaman, 17 bagian; 43 berkas unggahan seperti semula; setting teks
    website 40 label).
  - **Selisih tampilan**: `/layanan` vs `layanan.html` lama **0,087%** (1920 × 1414, tinggi sama) dan **0,073%**
    (390 × 2650, tinggi sama); `/portofolio` vs `portofolio.html` lama **0,034%** (1920 × 4365, tinggi sama) dan
    **0,007%** (390 × 5684, tinggi sama) — sisa beda hanya area header dan baris hak cipta/footer yang sudah
    dikenal. Screenshot: `docs/screenshot/admin-layanan-{1440,tambah-1440,ubah-1440}.png`,
    `admin-portofolio-{1440,tambah-1440,ubah-1440,baru-1440,galeri-1440}.png`,
    `layanan-{lama,baru}-{1920,390}.png`, `portofolio-{lama,baru}-{1920,390}.png`,
    `portofolio-detail-{1440,390}.png`.
- **Tahap 7A (Pengguna & Hak Akses — AUTH-4)** —
  - **Menu Pengguna** `/admin/pengguna` (grup **Pengaturan**, hanya Super Admin): daftar Nama, Email, Peran
    (badge), sakelar **Aktif**, Login terakhir; form Nama, Email, Peran (Super Admin / Editor), toggle Aktif,
    Password (wajib saat tambah, minimal 8 karakter; kosongkan saat ubah agar tidak diganti); tombol **Tambah
    pengguna**; filter Peran, Status, **Sampah**; **Ubah**, **Hapus** (masuk Sampah), **Pulihkan**, **Hapus
    permanen**.
  - **Super Admin aktif terakhir dilindungi** di empat lapis: form (pesan merah saat diturunkan/dinonaktifkan),
    tabel (sakelar & tombol Hapus permanen mati), model (`User::booted()` menolak perubahan dengan
    ValidationException), dan policy (`UserPolicy`); akun yang dinonaktifkan/dihapus tidak bisa masuk panel
    (`canAccessPanel` mensyaratkan `is_active` dan belum dihapus). Ditambah pengaman agar Super Admin aktif
    selalu ada minimal satu.
  - **Policy semua resource**: `ContentPolicy` untuk konten (editor boleh lihat/tambah/ubah/hapus ke Sampah/
    pulihkan/urutkan; **hapus permanen hanya Super Admin**), `AdminOnlyPolicy` untuk Pengguna, Menu, Umum &
    Kontak, Teks Website, dan Log Aktivitas; halaman kustom `UmumKontak` dan `TeksWebsite` memeriksa izin di
    `mount()` dan `save()` (`abort_unless(..., 403)`). `AppServiceProvider` mendaftarkan semua policy lewat
    `Gate::policy()`. AUTH-5 (2FA) sengaja tidak dikerjakan.
  - **Tes**: `tests/Feature/Admin/UserResourceTest.php` + `AuthorizationTest.php` (13 lulus, 98 assertion) —
    termasuk editor membuka URL langsung `/admin/pengguna`, `/admin/pengaturan-umum`, `/admin/teks-website`,
    `/admin/menu`, `/admin/log` mendapat **403**; editor ditolak hapus permanen; Super Admin terakhir tidak bisa
    dihapus/diturunkan/dinonaktifkan. Total suite saat itu 273 lulus.
  - **Diuji di browser** (Playwright): buat akun Editor lewat `/admin/pengguna`, login sebagai Editor → menu
    Pengguna/Pengaturan/Menu/Teks Website/Log tidak muncul, panel “Perubahan Terbaru” tidak tampil; buka URL
    langsung kelima halaman → halaman **403 bergaya website** (“Akses ditolak”), sedangkan `/admin/mitra` tetap
    200. Screenshot: `admin-pengguna-7b-1440.png`, `admin-pengguna-tambah-7b-1440.png`,
    `admin-dashboard-editor-7b-1440.png`, `admin-403-7b-1440.png`, `admin-mitra-editor-7b-1440.png`.

- **Tahap 7B (Kualitas & Keamanan — GEN-2, GEN-3, GEN-4)** —
  - **Sampah & Pulihkan di semua modul konten**: migrasi `2026_12_17_000018_add_soft_deletes_to_content_and_users`
    menambahkan `deleted_at` pada `categories`, `person_placements`, `portfolio_images`, `menu_items`, dan
    `users`. Tabel Kategori, Manajemen/Tim Ahli/Bersertifikat, Galeri Portofolio, Menu, dan Pengguna kini punya
    filter **Sampah** + aksi **Pulihkan** + **Hapus permanen** (dan aksi massal); route binding admin memakai
    `withoutGlobalScopes([SoftDeletingScope::class])` supaya data Sampah bisa dibuka/diedit. Hapus induk menu
    ikut menyembunyikan submenu (pulihkan induk ikut memulihkan); hapus kategori mengosongkan kategori tulisan
    (`Category::deleting`), bukan menghapus tulisan. Pesan validasi unik penempatan menyebut Sampah.
  - **Log aktivitas** `/admin/log` (hanya Super Admin, hanya baca): kolom Waktu, Pengguna, Aksi (badge),
    Modul, Data, Perubahan; filter Aksi & Modul. Trait `LogsActivity` dipasang di semua model konten +
    Pengaturan + Pengguna + Menu + relasi; mencatat created/updated/deleted/restored/forceDeleted, hanya bila
    ada admin yang login, membuang `password`, `remember_token`, `token`, `last_login_at` dari catatan, dan
    membaca judul data dengan aman (termasuk relasi yang sudah dihapus).
  - **Dashboard**: `app/Filament/Pages/Dashboard.php` + tampilan sendiri menampilkan kartu jumlah **Mitra**,
    **Data Orang**, **Artikel & Blog Terbit**, **Artikel & Blog Draf**, pintasan Halaman/Layanan/Portofolio,
    serta **Perubahan Terbaru** (8 log terakhir) yang hanya tampil untuk Super Admin.
  - **SEO & halaman galat**: `/sitemap.xml` memuat semua halaman terbit (bawaan + buatan admin), tulisan terbit
    (bukan draf/terjadwal/pratinjau/Sampah), dan proyek terbit dalam versi Indonesia & Inggris dengan
    `lastmod`. Halaman **403** dan **404** baru memakai layout publik (judul, penjelasan, tombol “Kembali ke
    Beranda”; `noindex, nofollow`) dengan 5 teks baru yang bisa diubah di Teks Website (grup **Halaman galat**,
    total 45 label / 7 kelompok; `SeederTest` settings 13 + 45 = **58**).
  - **Keamanan unggah**: `App\Filament\Support\ImageUpload::plain()` kini memeriksa isi berkas (`getimagesize` + MIME
    asli) untuk menolak gambar palsu/SVG/PHP yang menyamar sebagai JPG/PNG/WebP, dan memakai
    `App\Support\ImageOptimizer::store()`; semua unggahan gambar (Mitra termasuk, yang sebelumnya masih
    `FileUpload` biasa) melewati pemeriksaan ini. **Gambar lebih lebar dari 1920 px diperkecil otomatis** ke
    maksimal 1920 px (GD, format & proporsi dipertahankan); gambar ≤ 1920 px tidak diubah.
  - **Kinerja & keamanan tampilan**: eager load `parent`/`page` (Menu), `category` (Artikel & Blog, artikel
    terkait), `person` (Sertifikat), `placements` (Data Orang), `person` (Penempatan), `withCount('sections')`
    (Halaman); `Setting::allValues()` di-cache per permintaan (satu kueri untuk semua pengaturan, otomatis
    bersih saat ada perubahan); XSS di editor diuji (HTML berbahaya tersaring saat tampil, data mentah tidak
    diubah); tes akses tanpa izin dan N+1 ditambahkan.
  - **Tes**: 28 tes baru — `TrashTest` (5), `ActivityLogTest` (4), `DashboardTest` (2), `UploadSecurityTest` (4),
    `XssTest` (3), `PerformanceTest` (4), `SitemapTest` (2), `ErrorPagesTest` (4). Tes lama yang masih
    mengharapkan hapus permanen disesuaikan menjadi `assertSoftDeleted` (UserResourceTest ×2,
    PortfolioResourceTest, PlacementResourceTest, CategoryResourceTest). **Total akhir: 288 lulus
    (2.497 assertion).** `pint --test` bersih.
  - **Masalah ditemukan & diperbaiki selama 7B**: (1) saat menulis ulang model, satu skrip edit sempat
    memotong berkas model menjadi 0 byte — dipulihkan dari cadangan model di luar proyek lalu ditulis
    ulang dengan benar dan seluruh tes dijalankan ulang; (2) `LogsActivity` memanggil event `forceDeleted`/
    `restored` lewat `static::…()` sehingga muncul `LogicException: … may not be called on model … while it is
    being booted` pada model tanpa SoftDeletes (Pengaturan) — diperbaiki memakai
    `registerModelEvent('forceDeleted'|'restored')`; (3) log dengan kolom JSON (`title`) memicu `Cannot access
    offset of type string on string` — diperbaiki memakai `attributesToArray()`; (4) `MenuItem::children()`
    belum berurutan — ditambah `orderBy('sort_order')->orderBy('id')`; (5) beberapa tes lama masih menganggap
    hapus = permanen padahal sekarang masuk Sampah — ekspektasi tes disesuaikan; (6) setelah kode berubah,
    server lokal perlu migrasi `000018` dan `SettingSeeder` agar `deleted_at` & 5 teks galat ada — sudah
    dijalankan.
  - **Diuji di browser** (Playwright): dashboard Super Admin menampilkan 12 mitra, 8 orang, 2 terbit, 0 draf,
    dan daftar Perubahan Terbaru; buat kategori uji lewat `/admin/kategori` (slug otomatis
    `kategori-uji-7b`) → hapus masuk Sampah → filter Sampah → **Pulihkan** → muncul lagi di daftar normal →
    hapus lagi → **Hapus permanen** → hilang; `/admin/log` mencatat 6 perubahan dan tidak memuat kata sandi;
    `/sitemap.xml` memuat 22 URL (termasuk `/portofolio` dan `/en/`); halaman `/tidak-ada…` mengembalikan 404
    bergaya website. **Data uji dibersihkan**: database dikembalikan dari snapshot bersih di luar proyek
    (isi: 1 pengguna, 58 settings, 8 halaman, 17 bagian, 13 menu, 12 mitra, 8 orang, 10 penempatan,
    4 sertifikat, 5 layanan, 1 portofolio, 2 tulisan, 0 kategori, 0 log, 43 berkas unggahan), lalu snapshot
    final disimpan di luar proyek. Screenshot:
    `admin-dashboard-7b-1440.png`, `admin-dashboard-7b-berisi-1440.png`, `admin-log-7b-1440.png`,
    `admin-kategori-{7b,tambah-7b,sampah-7b,hapus-permanen-7b}-1440.png`, `halaman-404-7b-1440.png`.

- **Tahap 7C (Pindah & Rapikan — belum deploy)** —
  - **Pindah**: seluruh folder CMS disalin ke `D:\Octa tirta Invesment\octa-cms` (robocopy `/E`);
    salinan website lama (`Images/`, `blog`, `favicon.ico`, semua `.html`) ditaruh di `legacy/`; tes di
    lokasi baru tetap **288 lulus (2.497 assertion)**. Git repo baru di `octa-cms` dengan commit
    `sebelum dirapikan` (`cee6d89`).
  - **Perapian**: `prompt-opencode.md` dipindah ke `docs/prompt-opencode.md`; `AGENTS.md` dan `README.md`
    tetap di root; rujukan diperbarui. `App\Support\LegacyMedia` kini hanya membaca `legacy/` (fallback
    folder induk dihapus) dan `config/octa.php` disesuaikan. File yang dihapus: `.npmrc`, `package.json`,
    `vite.config.js`, `resources/css/app.css`, `resources/js/app.js`, `resources/views/welcome.blade.php`
    (scaffold Vite/welcome tidak dipakai) dan file cache/log sementara (`bootstrap/cache/pacE3D6.tmp`,
    `storage/logs/laravel.log`, `.phpunit.result.cache`). `public/favicon.ico` yang semula 0 byte diganti
    favicon asli dari `legacy/favicon.ico` agar browser tidak mendapat 404 saat meminta `/favicon.ico`.
  - **Dokumen**: MariaDB minimal **10.3** (bukan 10.6) di `README.md`, `docs/database.md`, `docs/progress.md`;
    `README.md` memuat cara menjalankan Windows (`jalankan.bat`, PHP `D:\tools\php83\php.exe`, cek MySQL)
    dan daftar lengkap menu admin; `docs/audit-legacy.md` dan `docs/perbedaan-tampilan.md` diberi catatan
    kondisi terbaru; `docs/teks-website.md` menyebut Tahap 7B.
  - **`jalankan.bat`**: memakai `D:\tools\php83\php.exe`, memeriksa koneksi MySQL lewat Laravel (pesan
    jelas bila MySQL mati/database belum siap), menjalankan server di `http://localhost:8000` dengan router
    Laravel (agar `/sitemap.xml` dan aset Livewire tidak 404), membuka browser ke `/admin`, dan tidak
    menjalankan migrate/seed. Jalur gagal (MySQL/database belum siap) sudah diuji.
  - **Verifikasi**: `php artisan test` **288 lulus (2.497 assertion)**; `pint --test` bersih. Browser check
    (Playwright) semua halaman publik utama (`/`, `/en`, `/tentang-kami`, `/manajemen`, `/tim-ahli`,
    `/layanan`, `/portofolio`, `/blog`, `/hubungi-kami`, `/sitemap.xml`) dan halaman admin utama (`/admin`,
    `/admin/mitra`, `/admin/halaman`, `/admin/artikel`, `/admin/pengguna`) status 200, 0 error console/404.
  - **Catatan**: database kerja MySQL `octa_cms` belum dibuat/di-migrate di MySQL (status saat ini: MySQL
    XAMPP menyala tetapi database belum ada); verifikasi browser memakai database SQLite sementara di
    `storage/app` yang sudah dihapus lagi. Data `public/uploads` tidak diubah (43 berkas).

- **Perbaikan bug MariaDB (Tahap 7D)** —
  - **Penyebab**: `GET /admin/halaman` error `SQLSTATE[42000] 1064 near 'key is null then 1 else 0 end'`.
    Kolom `key` adalah kata kunci reserved MariaDB/MySQL, sedangkan `orderByRaw` di `PagesTable` menulis
    `key` tanpa quoting (SQLite menerima, MariaDB menolak).
  - **Perbaikan**: `PagesTable` dan `MenuItemsTable` sekarang memakai `orderByRaw` dengan identifier yang
    dibungkus grammar Laravel (`$query->getQuery()->getGrammar()->wrap($query->qualifyColumn(...))`), sehingga
    menghasilkan `"key"` di SQLite dan `` `key` `` di MariaDB/MySQL. Pemeriksaan seluruh kode menemukan hanya
    dua query mentah tersebut; tidak ada `whereRaw`/`selectRaw`/`havingRaw`/`DB::raw` lain dan kolom `group`
    tidak dipakai di query mentah.
  - **Tes dua database**: `phpunit.mariadb.xml` ditambahkan (database terpisah `octa_cms_test`, kredensial
    dari `.env`), dan `tests/TestCase.php` memberi pengaman yang menghentikan tes sebelum boot jika database
    bukan `:memory:` dan tidak berakhiran `_test` (pengaman juga dicek ulang setelah konfigurasi dimuat).
    Database kerja `octa_cms` tidak disentuh.
  - **Tes baru**: `tests/Feature/Admin/AdminPagesTest.php` (semua halaman admin daftar/tambah/ubah, pencarian,
    filter, urutkan kolom, mode Urutkan) dan `tests/Feature/PublicPagesTest.php` (semua halaman publik ID & EN).
    Hasil akhir: **293 lulus (2.643 assertion) di SQLite in-memory** dan **293 lulus (2.643 assertion) di
    MariaDB `octa_cms_test`**; `pint --test` bersih. `config:clear` dijalankan sebelum setiap putaran tes.
  - **Pemeriksaan Layanan (tidak diubah)**: 4 layanan tanpa poin fitur dan gambar sudah cocok dengan
    `legacy/layanan.html` (hanya ikon SVG + judul + deskripsi; ikon memakai `Service::ICON_PATHS`), sedangkan
    Perizinan punya 3 poin fitur seperti legacy. Bukan bug.

- **Navbar hijau mode HP (admin)** —
  - **Yang dibuat**: partial `resources/views/filament/partials/mobile-navbar.blade.php` dirender lewat
    hook `PanelsRenderHook::BODY_START` di `AdminPanelProvider`; hanya tampil di bawah 1024px. Isinya:
    tombol hamburger (membuka sidebar Filament lewat `$store.sidebar.open()`), logo putih, dan nama
    perusahaan dari pengaturan `company_name`. Di halaman login (auth) navbar tampil tanpa hamburger.
  - **CSS** (`theme.css`): navbar `position: fixed` tinggi 56px, warna `--octa-forest` (#1E4B33), teks
    putih, `body.fi-body` diberi `padding-top: 56px`; tombol toggle bawaan Filament
    (`.fi-layout-sidebar-toggle-btn-ctn`) disembunyikan di HP. Desktop tidak berubah (navbar `display: none`).
  - **Verifikasi**: `npm run build` sukses; dicek di browser 390x844 (dasbor, daftar Mitra, form Umum &
    Kontak, ubah Halaman, halaman login): navbar hijau tampil, hamburger membuka sidebar, 0 overflow
    horizontal; desktop 1280x800 tetap seperti sebelumnya. `pint --test` bersih; tes terkait admin/auth
    lulus; seluruh tes PHPUnit lulus.

## Tertahan / perlu tindakan pemilik

**A. (Selesai di Tahap 7C) Folder `legacy/` sudah terisi.** Salinan website lama (`Images/`, `blog`,
`favicon.ico`, semua `.html`) sudah ada di `legacy/`; `App\Support\LegacyMedia` hanya membaca `legacy/`
(tidak lagi mencari folder induk) dan `LEGACY_PATH` tidak dipakai lagi.

**B. `docs/keputusan.md` no. 2–7 belum dijawab** (YouTube, jabatan Wisnu Salman, nama & jabatan pemilik
`Images/9.PNG`, fungsi audio, nama mitra tak bernama, pertanyaan audit lainnya). Tidak menghalangi Tahap 1.

**C. PHP di mesin ini 8.2.0 (XAMPP), padahal Laravel 13 butuh PHP 8.3+.** Gunakan PHP 8.3.37 portable
di `D:\tools\php83\php.exe` (di luar proyek, tidak mengubah XAMPP) seperti yang dipakai `jalankan.bat`,
atau taruh `D:\tools\php83` di depan PATH. Pastikan cPanel bisa 8.3+ sebelum Tahap 8.

**D. Database kerja MySQL belum dibuat.** MySQL XAMPP sudah menyala (MariaDB **10.4.27**, memenuhi minimal
**10.3**), tetapi database `octa_cms` belum ada. Langkah pemilik: buat database kosong `octa_cms` lewat
phpMyAdmin, lalu dari folder proyek jalankan sekali `D:\tools\php83\php.exe artisan migrate --seed`.
Jangan memakai `migrate:fresh` atau `db:wipe` bila data sudah terisi.

**E. `laravel/boost` sudah terpasang (dev), `boost:install` belum dijalankan** — dijalankan pemilik.

**F. Batas unggah PHP untuk gambar (50 MB) dan video hero (20 MB).** Agar gambar sampai 50 MB dan video MP4
20 MB bisa diunggah dari admin, atur PHP di server/cPanel: `upload_max_filesize = 64M`, `post_max_size = 80M`
(disarankan juga `max_execution_time = 180` dan `memory_limit = 512M`). Batas sementara Livewire 60 MB
(`config/livewire.php` `max:61440`); form gambar 50 MB, video 20 MB. Tanpa ini unggahan besar akan ditolak
server sebelum sampai ke aplikasi (muncul pesan “Berkas gagal diunggah”).

## Catatan Tahap 2 (keputusan teknis yang diambil)

1. **posts = 2, bukan 1.** `docs/database.md` §5 menulis 1 tulisan; legacy `blog.html` memuat **2 artikel**
   ("Artikel & Pembahasan Holistik" dan "Bahaya Timbal & Klorin dalam Air terhadap Kesehatan"). Menurut
   `AGENTS.md` legacy lebih kuat daripada docs untuk konten, jadi keduanya di-seed. `database.md` belum
   diubah — menunggu keputusan pemilik (`docs/keputusan.md` no. 7).
2. **Bagian CO-FOUNDERS di `blog.html`** (2 orang + 8 paragraf) di-seed sebagai satu `page_sections`
   bertipe **`founder_cards`** di halaman `blog`. Tipe ini belum ada di `docs/database.md` §4 (tidak ada tabel
   lain yang cocok). Perlu keputusan pemilik (no. 5) apakah dipertahankan atau dihapus.
3. **Jabatan manajemen** disimpan sebagai satu teks gabungan persis seperti `docs/database.md` §5, mis.
   `Founder, Board of Director`. Di legacy teks itu tampil sebagai dua baris (role + badge).
4. **Sertifikat:** `title` = "SERTIFIKAT KOMPETENSI" / "COMPETENCY CERTIFICATE", `category` = PPPA/AMDAL.
   Pemilik (`person_id`) **null** — legacy tidak menyebut pemilik sertifikat (belum pasti). Alt lama
   "Sertifikat PPPA 1" dsb. tidak disimpan terpisah.
5. **`published_at`** kedua artikel = waktu seeder dijalankan, karena legacy tidak mencantumkan tanggal.
6. **Media** disalin ke `public/uploads/legacy/` dengan nama tetap & aman (mis. `card-t3.png`), **bukan**
   nama acak, supaya seeder bisa dijalankan ulang tanpa menggandakan file. 42 file, 35 MB (termasuk video
   18,3 MB dan audio 10,4 MB).
7. **`youtube_url`** disimpan apa adanya dari legacy (`https://youtube.com`) karena keputusan no. 2 belum ada.
8. **`whatsapp_number`** = `628151884883` sesuai keputusan K-01 (berbeda dari legacy).
9. **`audio_enabled` = true** (legacy memutar audio); menunggu keputusan no. 5.
10. **Teks tanpa EN** dibiarkan kosong/tidak ada (tanpa terjemahan karangan), jadi jatuh ke bahasa `id` —
    daftarnya ada di laporan Tahap 2.

## Temuan audit yang sudah pasti dan memengaruhi tahap berikutnya

Rincian dan kutipan baris ada di `docs/audit-legacy.md`.

| Temuan | Terdampak di tahap |
|---|---|
| Tidak ada file `.css`/`.js`; semua CSS/JS inline + Tailwind Play CDN | 1, 3 |
| `setLanguage` menghapus ikon `<svg>` di menu HP dan panah dropdown desktop | 3 |
| `blog.html` punya 2 artikel (dokumen menulis 1) + bagian CO-FOUNDERS yang belum ada tabelnya | 2, 5, 6 |
| Hero Beranda adalah slider 3 slide; blok `hero` di `database.md` belum bisa menampungnya | 2, 3, 6 |
| `Manajemen.html` satu grid 3 kolom, tanpa tingkat/baris; `design-brief.md` meminta baris per tingkat | 4 (selesai 4B) |
| Audio 10,4 MB > batas 10 MB; video 18,3 MB (hampir batas 20 MB) | 2, 8 |
| Tidak ada `<meta name="description">`; favicon hanya di `index.html` | 3, 7 |
| Fragmen `blog` (tanpa ekstensi) berisi contoh artikel fiktif + 3 gambar yang tidak ada | 5 |
| CSS mati `.img-gallery`/`.img-item` di `portofolio.html` | 3 |

## Pola modul admin (dibuat di Tahap 4A — Mitra, pakai ulang untuk modul berikutnya)

Urutan kerja yang terbukti rapi untuk tiap modul konten (Manajemen, Tim Ahli, Layanan, dst.):

1. **Model** (`app/Models/…`): `$fillable`, `casts()`, soft delete; tambah scope `scopeVisible()` /
   `scopeOrdered()`, dan hook `static::creating()` untuk mengisi `sort_order = max + 1` bila kosong
   supaya data baru selalu masuk urutan terakhir. Aksi geser ditaruh di model (`moveUp()`, `moveDown()`,
   `canMoveUp()`, `canMoveDown()`) yang menukar posisi lalu menomori ulang 1..N dalam transaksi —
   dipakai tombol Naik/Turun sekaligus gampang dites.
2. **Resource Filament** di `app/Filament/Resources/<Plural>/` — buat kerangkanya dulu dengan
   `php artisan make:filament-resource Nama --soft-deletes --record-title-attribute=name --not-embedded`,
   lalu isi 4 berkas hasilnya:
   - `<Nama>Resource.php`: `$slug` (mis. `mitra`), `$modelLabel`, `$pluralModelLabel`, `$navigationLabel`,
     `$navigationGroup = 'Perusahaan'`, `$navigationIcon`, `$navigationSort`; `getRecordRouteBindingEloquentQuery()`
     tetap `withoutGlobalScopes([SoftDeletingScope::class])` supaya data sampah bisa dibuka.
   - `Schemas/<Nama>Form.php`: label + helperText Indonesia, `required()`, `maxLength()`, `url()`;
     unggahan gambar: `->image()->acceptedFileTypes(['image/jpeg','image/png','image/webp'])`,
     `->disk('uploads')->directory('…')->maxSize(2048)->imagePreviewHeight('120')->required()`;
     `->validationMessages([...])` untuk pesan Indonesia (required, mimetypes, max, url).
     Nama file acak otomatis (jangan panggil `preserveFilenames()`). Daftar tipe file inilah yang menolak SVG/PHP.
   - `Tables/<Plural>Table.php`: kolom `ImageColumn` (`disk('uploads')`, `imageHeight`, `extraImgAttributes(['style' => 'object-fit: contain;'])`),
     `TextColumn->searchable()` (jangan `sortable()` kalau tabel diurutkan manual), `ToggleColumn` untuk
     tampil/sembunyi (`->disabled(fn ($record) => $record->trashed())`);
     `->defaultSort('sort_order')->reorderable('sort_order')` + `reorderRecordsTriggerAction()` berlabel
     “Urutkan”/“Selesai mengurutkan” + `afterReordering()` kirim notifikasi;
     `TrashedFilter::make()` diberi label “Sampah” + placeholder/True/FalseLabel Indonesia;
     `recordActions`: action `naik` & `turun` (`iconButton`, `disabled()` di ujung, `->action()` pakai model,
     `successNotificationTitle`), lalu `EditAction`, `DeleteAction`, `RestoreAction`, `ForceDeleteAction`
     (semuanya sudah minta konfirmasi bawaan); `toolbarActions`: `BulkActionGroup` berisi
     `DeleteBulkAction`, `ForceDeleteBulkAction`, `RestoreBulkAction`;
     `emptyStateHeading/Description/Actions` berisi ajakan “Tambah …”.
     `->paginationPageOptions([10, 25, 50])->defaultPaginationPageOption(25)` supaya data awal muat 1 halaman.
   - `Pages/`: `List…` (CreateAction berlabel “Tambah …”), `Create…` (notifikasi + redirect ke daftar +
     tombol “Simpan”, “Simpan & tambah lagi”, “Batal”), `Edit…` (aksi header Hapus/Pulihkan/Hapus permanen
     + judul notifikasi simpan).
3. **Halaman publik**: ganti query ke scope model (`::visible()->ordered()`); jangan ubah CSS/markup lama —
   kalau perlu penyesuaian jumlah data, tambahkan partial CSS terpisah (`public/partials/css-tambahan.blade.php`)
   yang di-`@include` setelah CSS lama.
4. **Tes** (`tests/Feature/Admin/<Modul>Test.php`, SQLite in-memory + `Storage::fake('uploads')`):
   siapkan admin (`User::factory()->superAdmin()`), `Filament::setCurrentPanel(Filament::getPanel('admin'))`,
   dan halaman `home` + `PageSection` lewat factory (tidak perlu `DatabaseSeeder` yang berat).
   `Livewire::test(CreateX::class)->fillForm([... + UploadedFile::fake()->image()])->call('create')`;
   `assertHasFormErrors([...])` untuk validasi; `->callTableAction('naik', $record)`,
   `->call('reorderTable', [$id,...])`, `->call('updateTableColumnState', 'is_visible', (string) $id, false)`,
   `->mountTableAction('delete', $record)->assertMountedActionModalSee(...)->callMountedTableAction()`,
   `->filterTable('trashed', false)->assertCanSeeTableRecords([...])->callTableAction('restore', $record)`;
   tutup dengan cek `GET /` `assertSee`/`assertSeeInOrder` supaya “perubahan admin terlihat di Beranda” ikut teruji.
5. **Verifikasi manual** (sekali per modul): login ke `/admin`, buka halamannya, screenshot, lalu coba alur
   utama di browser; setelah selesai hapus data uji dan kembalikan data asli.
6. **Pelengkap dari Tahap 4B** (supaya tidak terulang):
   - **Unggahan foto orang**: `ImageUpload::cropped()` langsung mengunggah foto apa adanya (rasio 4:5 hanya
     disarankan); jangan pasang `automaticallyOpenImageEditorForAspectRatio()` karena lapisan alat potongnya
     menutupi tombol Simpan dan mudah dikira gagal. Alat potong tetap ada sebagai tombol pensil opsional.
   - **Aksi hapus/ubah yang dijaga**: kalau `action()` diganti closure sendiri, panggil `$action->failure()`
     saat ditolak dan pasang `->successNotification(null)` (notifikasi dikirim sendiri) — kalau tidak,
     Filament tetap menampilkan “berhasil dihapus” padahal ditolak. Lihat `PeopleTable` / `EditPerson`.
   - **Judul halaman/bahasa**: `getTitle()` di halaman Create/Edit diisi sendiri (mis. “Tambah orang di
     Manajemen”, “Ubah sertifikat”) karena terjemahan Filament untuk `id` belum tentu pas.
   - **Form penempatan bisa mengubah data orang**: nama & foto orang diambil dulu dari data form
     (`SyncsPersonFromPlacementForm` + `PlacementForm::syncPerson()`), karena bukan kolom tabel penempatan.
7. **Pelengkap dari Tahap 5** (dipakai untuk tahap berikutnya):
   - **RichEditor + Livewire**: isi editor disimpan sebagai HTML per bahasa, tetapi state Livewire-nya JSON
     TipTap bertingkat. Tabel di dalam daftar bisa melewati batas bawaan Livewire (`payload.max_nesting_depth`
     = 10) dan membuat simpan gagal; `config/livewire.php` sudah diterbitkan dengan batas **30**.
   - **Gambar di dalam isi**: `RichEditor` → `fileAttachmentsDisk('uploads')`, `fileAttachmentsDirectory('posts')`,
     `fileAttachmentsAcceptedFileTypes(ImageUpload::TYPES)`, `fileAttachmentsMaxSize(ImageUpload::MAX_KB)`,
     dan `getFileAttachmentUrlUsing(fn ($file) => '/uploads/'.ltrim($file, '/'))` supaya alamat gambar relatif.
   - **Sanitasi tampilan**: `App\Support\PostContent::render()` / `plain()` (symfony/html-sanitizer, sudah ada).
   - **Draf/terjadwal**: selalu lewat scope `Post::published()`; halaman pratinjau dicek `canAccessPanel`.
   - **Judul/URL beranak**: `SiteChrome::currentPageKey()` sekarang mengambil bagian sebelum titik pertama
     (`blog.show` → `blog`) supaya menu aktif tetap benar di halaman detail.
8. **Pelengkap dari Tahap 6A**:
   - **Data kontak satu tempat**: `App\Support\Contacts` (normalisasi WhatsApp, `wa.me`, tautan email Gmail,
     YouTube kosong → null) + `Setting::set()` / `whatsappLink()` / `emailLink()` / `youtubeUrl()`.
     `SiteChrome` menormalkan `whatsapp_number` juga saat membaca. Halaman `contact.blade.php` mengambil tautan
     & detail dari `Setting`, hanya judul/tombol dari data bagian `contact_cards`.
   - **Halaman admin khusus (bukan Resource)**: contoh lengkap di `app/Filament/Pages/UmumKontak.php` —
     `public ?array $data`, `defaultForm()->statePath('data')`, `form(Schema)`, `content(Schema)` dengan
     `Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('save')`, `mount()` →
     `$this->form->fill(...)`, `save()` → `getState()` + `Setting::set()` + `form->fill()` ulang. Field
     `FileUpload` yang dikosongkan berarti “pakai berkas lama” (nilai lama dipertahankan di `save()`).
   - **Menu**: `MenuItem::parentOptions()`, `siblingQuery()`, `moveUp/moveDown`, `renumber()`, `sort_order`
     otomatis per kelompok (lokasi + induk), `LOCATION_LABELS`; `MenuItemsTable` memakai
     `reorderable('sort_order', condition: ...)` yang aktif hanya bila filter `location` **dan** `induk` terisi.
   - **Mengganti berkas lama (sudah diperbaiki 19 Des 2026)**: dulu (Filament 5.12.6 + Livewire 4) memilih
     berkas baru langsung pada field yang sudah berisi berkas **tidak memulai unggahan** (berkas lama terhapus
     dari pratinjau, berkas baru tidak terkirim). Penyebabnya bug Filament yang diperbaiki di v5.12.7
     (“preserve queued FileUpload replacements”, PR #21427). Proyek sekarang memakai Filament v5.12.7, jadi
     unggah berkas baru langsung menggantikan berkas lama di semua field (logo/favicon/audio di Pengaturan,
     logo Mitra, sampul Artikel, foto orang, gambar halaman); teks bantuan sudah disesuaikan. Klik × (Hapus)
     tetap berfungsi untuk mengosongkan gambar.
   - **Menu HP**: tombol submenu memakai kelas `.mobile-sub-toggle` + `.mobile-sub-arrow`, panel `.mobile-sub`;
     JS di `layouts/partials/js-mobile` mengikat semua toggle dan memperbesar tinggi `#menu-mobile` saat submenu
     dibuka.
9. **Pelengkap dari Tahap 6B**:
   - **Form dinamis per jenis blok**: `SectionForm` memakai `Grid::make(1)->key('dynamicFields', isInheritable: false)`
     dengan `->schema(fn (Get $get) => self::bagian($get('type')))`; `isInheritable: false` wajib supaya nama field
     tidak berawalan `dynamicFields.` (state path tetap `heading.id`, `body`, dst.). Saat pilihan `type` berubah,
     `afterStateUpdated` memanggil `SectionForm::schemaAnak($component, 'dynamicFields')?->fill()` (mencari grid
     dengan naik ke container induk, karena `Select` berada di dalam grid lain) agar **nilai bawaan** field baru
     (mis. posisi gambar `kiri`, gaya tombol `primary`) ikut terisi. Pola sama dipakai untuk slide hero
     (`mediaSlide`: gambar vs video).
   - **Data bagian**: `PageSection` — konstanta `TYPE_*`, `TYPE_LABELS`, `ALLOWED_BY_PAGE`, `ALLOWED_CUSTOM`,
     `ICONS` + `ICON_PATHS`, `paragraphs()` (membaca daftar paragraf maupun objek lama), `ringkasan()`, `moveUp/moveDown`,
     `renumber()`; tabel `PagesTable` memakai `modifyQueryUsing(...->withCount('sections'))` untuk kolom jumlah Bagian.
   - **Teks antarmuka**: `App\Support\Teks` — `DEFAULTS` (37 kunci `grup.nama`), `LABELS`, `settingKey()` (`teks_…`),
     `formKey()` (titik → garis bawah), `get()` dengan cadangan bawaan, `values()`; halaman `TeksWebsite` menyimpan
     ke `settings` grup `teks`.
   - **Meta SEO & alamat**: partial `layouts/partials/meta.blade.php` (`@hasSection('meta')` → `@yield('meta')`,
     kalau tidak ada memakai `$page->metaTitle()`, `metaDescription()`, `url()`); `Page::metaTitle()`/`metaDescription()`/
     `uniqueSlug()`/`slugDari()`; `PageController` untuk `/halaman/{slug}`; `Urls::pagePath()` → `/halaman/{slug}` untuk
     halaman tanpa `key`.
   - **Unggah video hero**: `config/livewire.php` `temporary_file_upload.rules = ['required', 'file', 'max:20480']`;
     `FileUpload` `acceptedFileTypes(['video/mp4', 'video/x-m4v'])` + `maxSize(20480)` + `directory('hero-video')`.
     Mengganti berkas lama tetap perlu klik × (Hapus) dulu (batasan Livewire 4 di atas).
   - **Tes unggah di Livewire**: `fillForm` mengganti seluruh state form; untuk bagian relation manager gunakan
     `mountTableAction('create')->fillForm([...])->callMountedTableAction()` dan bungkus berkas di dalam repeater
     sebagai array (`'media' => [UploadedFile…]`).

10. **Pelengkap dari Tahap 6C**:
   - **Blok portofolio dinamis**: `PortfolioForm::isianBlok()` + `siapkanBlokUntukForm()` / `rapikanBlokUntukSimpan()`
     menjadi jembatan format form ↔ database. Format database (`blocks`): `rich_text` `{heading, body}`;
     `bullet_list` / `process_steps` `{heading, items, note?}`; `comparison_table`
     `{heading, aspect_label, columns: [2], groups: [{title, rows: [{label, values: [2]}]}]}` (semua teks
     dwibahasa `{id, en}`); `image` `{media}` (string path). Slug otomatis unik di `Portfolio::uniqueSlug()`,
     tetap boleh diganti manual, dibekukan otomatis setelah status Terbit; `Service::uniqueSlug()` sama.
   - **Layanan**: `Service::ICON_PATHS` memetakan 5 slug layanan lama ke bentuk SVG bawaannya (`ICON_DEFAULT`
     untuk layanan baru); `image_path` yang terisi menggantikan ikon. Scope `Service::visible()`, `inFooter()`,
     `ordered()`; `Portfolio::published()`, `ordered()`; `PortfolioImage` punya `moveUp/moveDown` yang dibatasi
     per `portfolio_id`. `Urls::portfolio($portfolio)` → `/portofolio/{slug}` (atau `/en/...`).
   - **Tes Livewire untuk file di form**: `fillForm()` melewati hidrasi otomatis FileUpload, jadi path berkas
     yang sudah ada diisi sebagai array (`'cover_path' => ['portfolios/a.png']`, `'media' => ['...']`); berkas
     baru di dalam repeater juga dibungkus array (`'media' => [UploadedFile…]`). Test tabel relation manager
     memakai `mountTableAction('create')->fillForm([...])->callMountedTableAction()`.
   - **Browser**: RelationManager di halaman Ubah dimuat malas saat digulir ke bawah; tunggu tombol
     "Tambah gambar" muncul setelah menggulir sebelum mengklik. Saat mengisi Select di halaman dengan beberapa
     Select, pilih opsi dengan `[role=option]:visible` agar tidak mengambil opsi milik dropdown lain yang
     tersembunyi. FilePond menampilkan teks "Pengunggahan selesai" (bukan "Mengunggah"), jadi tunggu hilangnya
     teks "Mengunggah" saja.
11. **Pelengkap Tahap 7E — perbaikan unggah foto/gambar**:
   - **Penyebab**: (a) `ImageUpload::cropped()` memasang `automaticallyOpenImageEditorForAspectRatio()`
     sehingga alat potong menutupi seluruh halaman dan tombol **Simpan** form tidak bisa diklik sebelum
     potongan disimpan; foto yang belum 4:5 juga divalidasi ketat; (b) semua field gambar dibatasi 2 MB,
     padahal foto HP/kamera umumnya 3–10 MB sehingga langsung muncul “Berkas terlalu besar”;
     (c) URL disk `uploads` memakai `APP_URL` (`http://localhost:8000/uploads`), sehingga pratinjau bisa
     gagal dimuat bila admin membuka lewat `127.0.0.1` atau alamat lain (CORS/fetch gagal).
   - **Perbaikan**: `ImageUpload::cropped()` sekarang hanya mengunggah langsung (tanpa buka paksa/dipotong
     otomatis); alat potong tetap opsional lewat tombol pensil. Validasi rasio 4:5 dihapus dari field;
     `ImageUpload::MAX_KB = 51200` (50 MB) dan semua helper/validasi menyebut 50 MB; pesan “Hapus dulu
     untuk mengganti” ditambahkan di helper foto/logo/sampul. Batas sementara Livewire dinaikkan ke
     60 MB (`max:61440`) dan batas PHP lokal `upload_max_filesize=64M`, `post_max_size=80M`
     (`jalankan.bat` + `D:/tools/php83/php.ini`). Pesan galat unggah Livewire diberi terjemahan Indonesia
     (`lang/id.json`: `validation.uploaded`, `validation.max.file`). `config/filesystems.php` disk
     `uploads` memakai URL relatif `/uploads` (pratinjau selalu satu origin). `ImageOptimizer` tetap
     mengecilkan gambar >1920 px (contoh uji 10,9 MB 3200×2400 → 1,75 MB 1920×1440). Foto non-4:5
     (mis. 1200×800) diterima. Tes: `UploadSecurityTest::test_foto_berukuran_30mb_dan_tidak_4_5_tetap_diterima`,
     batas tolak di 5 berkas tes diubah ke >50 MB, tes disk uploads memeriksa URL `/uploads`.
   - **Uji browser** (Playwright, server uji SQLite terpisah, 0 error console/HTTP): Data Orang dengan foto
     10,9 MB → langsung tersimpan; Tim Ahli: tombol **+** → “Tambah orang baru” + foto 10,9 MB → Buat →
     Simpan penempatan berhasil; Bersertifikat alur sama berhasil; Sertifikat dengan foto 10,9 MB berhasil;
     edit Data Orang: alat potong opsional (tombol pensil → Simpan potong → Simpan form) berhasil; ganti
     foto lama (klik Hapus → unggah 10,9 MB → Simpan) berhasil; unggah foto 16,8 MB ditolak FilePond
     dengan pesan ukuran (bukan error server), berkas 14,7 MB lolos. Setelah batas dinaikkan ke 50 MB,
     unggah berkas >15 MB (mis. 20–30 MB) diuji ulang di server uji dengan batas PHP baru. File uji di
     `public/uploads` sudah dihapus.

12. **Pelengkap Tahap 7F — brand panel admin**:
   - **Warna dashboard (7G)**: kartu angka, panel Pintasan/Perubahan Terbaru, tabel, dan tautan memakai variabel
     warna Filament (`--gray-*`, `--primary-*`). Mode terang: kartu putih, aksen hijau tua; mode gelap
     (`.dark`): kartu `--gray-900`, garis `--gray-800`, teks `--gray-100`, angka/tautan hijau terang
     `--primary-400/300`; pintasan berbentuk chip. Diuji browser mode gelap: 0 elemen latar putih di area
     utama/sidebar/topbar, 0 error console. `AdminPanelProvider` memakai `Setting::text('company_name')`
   (fallback `PT. OCTA TIRTA INVESTMENT`) untuk `brandName`, dan `brandLogo` berupa HTML (partial
   `resources/views/filament/partials/brand.blade.php`) berisi ikon hijau `public/images/logo-octa.png`
   (disalin dari `legacy/Images/Logo.png`) + nama lengkap. Logo putih lama tidak dipakai karena tidak
   terlihat di latar terang panel. Diuji di browser: halaman login, sidebar/dashboard, judul tab, dan
   tampilan HP 390 px — logo termuat (424×392), nama lengkap utuh tanpa terpotong, 0 error console.

13. **Pelengkap Tahap 8 — persiapan deploy**:
   - **Paket**: folder salinan `octa-cms-paket` (composer `--no-dev --optimize-autoloader`,
     `php artisan filament:assets`, tanpa `.env`/`node_modules`/`legacy`/`.git`/`tests`/`docs`, termasuk
     `public/uploads` 45 berkas + `public/images/logo-octa.png`) lalu dizip menjadi
     `octa-cms-siap-deploy.zip` di `D:\Octa tirta Invesment\`. Tidak ada build Node karena proyek tidak
     memakai `package.json`; aset CSS/JS Filament dipublikasikan lewat `filament:assets`.
   - **Dump SQL**: `D:\Octa tirta Invesment\octa_cms.sql` (MariaDB 10.4, 23 tabel, 1 akun admin,
     8 halaman, 58 pengaturan, 2 artikel, 12 mitra, 9 orang; termasuk data yang ditambahkan pemilik
     dan akun admin `admin@contoh.com` — ganti password setelah deploy).
   - **Uji folder salinan**: dump diimpor ke database uji `octa_cms_deploytest`; server dijalankan dari
     `octa-cms-paket/public` dengan `APP_ENV=production`, `APP_DEBUG=false`, `php artisan optimize`,
     batas PHP 64M/80M. Hasil: 9 URL publik (termasuk `/sitemap.xml`) 200, 10 halaman admin 200, login
     dan brand `PT. OCTA TIRTA INVESTMENT` tampil, aset CSS/JS/logo/upload 200, halaman 404 tanpa jejak
     debug, 0 error console (kecuali 404 yang memang disengaja). Database uji dihapus setelah uji.
   - **Berkas upload pemilik**: dua foto unggahan yang sempat hilang saat pembersihan folder uji
     dipulihkan di proyek kerja dan paket: `public/uploads/people/7i5rpL01g2Up1Hdr90e7Fz9KmmrWrfvUZFdQ2kii.jpg`
     (sama dengan `legacy/Images/2.jpeg`) dan
     `public/uploads/people/O8yp4SB0hNiMDfF3Pg8DPPGMRh7gXeSmpTgd5nwk.png` (dari file asli pemilik).
   - **Panduan**: `docs/deploy.md` — pertanyaan server (PHP 8.3+, Terminal, document root), backup,
     setelan PHP 64M/80M/180s/512M, database, impor SQL, Opsi A (document root ke `public`) dan Opsi B
     (`public_html` tetap, aplikasi di luar), `.env` + `APP_KEY` (Terminal/Cron), izin folder, uji
     website/admin, backup rutin, rollback ke website lama, dan masalah umum.

14. **Pelengkap Tahap 8 — persiapan deploy Railway**:
   - **Dockerfile** (`php:8.3.27-apache-bookworm`): ekstensi `intl`, `mbstring`, `pdo_mysql`,
     `fileinfo`, `gd` (JPEG/PNG/WebP/FreeType), `zip`, `openssl`, `curl`, `dom`, `xml`, `bcmath`,
     `exif`, `opcache`; `composer install --no-dev --optimize-autoloader`; `php artisan filament:assets`;
     salin 45 file `public/uploads` ke `/var/www/uploads-seed`; document root `/var/www/html/public`;
     blokir PHP di `/uploads`; batas PHP 64M/80M/180s/512M; `railway.json` healthcheck `/up`.
   - **`start.sh`**: membuat folder runtime, menyalin seed uploads ke Railway Volume
     `/var/www/html/public/uploads` dengan `cp -a -n` (tidak menimpa file pemilik), `storage:link`,
     `config:cache`, `route:cache`, `view:cache`, lalu Apache di port dinamis `$PORT`.
   - **Reverse proxy/HTTPS**: `bootstrap/app.php` trust proxies Railway (`X-Forwarded-For/Host/Port/Proto`);
     `AppServiceProvider` memanggil `URL::forceScheme('https')` saat `APP_ENV=production`.
   - **Uji Docker lokal**: image berhasil dibangun; container produksi + MariaDB uji diimpor
     `octa_cms.sql` (23 tabel, 1 user, 8 halaman, 58 settings): 9 URL publik + `/up` + `/admin/login`
     200, upload/logo 200, 404 tanpa debug, `URL::to` = `https://...`, header proxy Railway dibaca,
     cookie `secure`. Uji browser (container staging, `APP_DEBUG=false`): login + 10 halaman admin 200,
     0 error console/HTTP. Uji volume: 45 file seed tersalin otomatis ke volume kosong; file uji tetap
     ada setelah restart. Semua container/database/volume/script uji lokal dibersihkan.
   - **Dokumen**: `docs/deploy-railway.md` berisi daftar env lengkap, langkah dashboard (project,
     MySQL, volume, domain, variabel, impor SQL, uji login), opsi GitHub/CLI, backup, dan masalah umum.
   - **Status deploy**: Railway CLI sudah login sebagai M.Fauzi Nurfadilah, tetapi `railway up` ditolak
     dengan pesan `Your trial has expired. Please select a plan to continue using Railway.` Jadi deploy
     ke akun Railway belum dijalankan sampai pemilik memilih paket/plan di dashboard Railway; semua
     konfigurasi siap dan sudah teruji di Docker lokal.

15. **Deploy Railway live (17 Desember 2026)**:
   - **Akun/project**: Railway login `uji fadilah`; project `octa-cms` (`bf8a8755-8cde-4916-b49e-c05b4313c592`),
     service web `octa-cms` (`df9e6129-d208-428b-871b-698d0ceb0ba6`), service database `MySQL`
     (MySQL 9.7.4, `be233d06-a580-43b1-a15f-3a9abdd46765`), domain publik
     **https://octa-cms-production.up.railway.app** (http→https 301).
   - **Volume**: `octa-cms-volume` 500 MB terpasang di `/var/www/html/public/uploads`; 45 file seed
     (foto lama + 2 foto pemilik) tersalin otomatis ke volume dan terlayani 200.
   - **Environment**: semua variabel produksi diset di service web (APP_ENV=production,
     APP_DEBUG=false, APP_KEY baru, APP_URL domain Railway, DB_* merujuk `${{MySQL.MYSQL*}}`,
     SESSION_SECURE_COOKIE=true, PORT=8080, dll.).
   - **Database**: `octa_cms.sql` diimpor ke MySQL Railway lewat TCP proxy sementara (sudah dihapus);
     terverifikasi 23 tabel, users=1, pages=8, settings=58, posts=2, people=9.
   - **Masalah Railway & perbaikan**: setelah volume terpasang, Apache gagal start dengan
     `AH00534: apache2: Configuration error: More than one MPM loaded` (masalah runtime VM Railway).
     `start.sh` dan `Dockerfile` sekarang menonaktifkan `mpm_event`/`mpm_worker`, menghapus sisa
     symlink, dan memaksa `mpm_prefork`. Deployment `b828124d-70b2-4c7a-a4b6-4d45e160ce44` SUCCESS.
   - **Uji live**: 9 URL publik + `/up` + `/admin/login` + uploads lama/people 200; login Playwright
     sebagai admin berhasil; 12 halaman admin 200 (termasuk Pengaturan Umum, Teks Website, Pengguna,
     Log, Mitra, Artikel, Portofolio, Layanan, Halaman, Data Orang, Tim Ahli, Bersertifikat, Sertifikat);
     brand/logo tampil; 0 error console (kecuali 404 yang sengaja diuji).
   - **Tindak lanjut pemilik**: ganti password & email admin `admin@contoh.com`; commit/push perubahan
     belum di-commit bila ingin GitHub autodeploy; backup database/uploads rutin.

16. **Rapikan repo, GitHub, dan workspace VS Code (17 Desember 2026)**:
   - Folder sumber `legacy/` (47 MB) dihapus dari proyek setelah `LegacyMedia::copy()` diubah membaca
     sumber dari `public/uploads/legacy/` (42 file runtime tetap ada dan ikut di repo). `config/octa.php`
     dihapus karena tidak lagi dipakai. Tes lengkap: **295 passed, 2657 assertions**.
   - Proyek di-commit dan di-push ke repo GitHub baru
     `https://github.com/Octa-Tirta-Investment/Octa-Tirta-Invesment-Cms` (branch `main`, commit
     `9318fd9` lalu merge `300def6` dengan initial commit repo). Semua perubahan sudah tersimpan di GitHub.
   - **Koneksi sumber Railway ke GitHub belum berhasil**: `railway service source connect` ditolak
     `User does not have access to the repo` karena Railway GitHub App belum diberi akses ke repo/org
     `Octa-Tirta-Investment`. Deploy live masih memakai upload CLI (`railway up`); perlu authorize repo
     di Railway dashboard/GitHub App agar push otomatis deploy.
   - **Workspace VS Code** `Octatirtainvestment/Octa-Tirta.code-workspace` dibuat dan dibuka: berisi
     folder `CMS Laravel + Website (octa-cms)` (`../octa-cms`) dan `Website Lama (GitHub Pages)`.
     Salinan lama `octa-cms-dokumen` (295 MB) disembunyikan dari Explorer/search, tidak dihapus.
   - **Custom domain** `octatirtainvestment.com` sudah terdaftar di Railway tetapi status
     `Verified: no`, sertifikat masih `VALIDATING_OWNERSHIP`; DNS Cloudflare masih A record GitHub Pages
     (CNAME `@` → `uobeaw2i.up.railway.app` dan TXT `_railway-verify` belum diisi pemilik).

17. **GitHub source Railway terhubung (17 Desember 2026)**:
   - Akun Railway `uji fadilah` berhasil menautkan akun GitHub (`githubProviderId` terisi), lalu
     `railway service source connect --repo Octa-Tirta-Investment/Octa-Tirta-Invesment-Cms --branch main
     --service octa-cms` berhasil: service `octa-cms` sekarang bersumber dari GitHub branch `main`.
   - Redeploy dari source (`railway service redeploy --from-source`) berhasil: deployment
     `f5330f23-f5db-40db-b114-602230e91374` **SUCCESS**, Apache start normal, halaman publik/admin/uploads
     tetap 200. Push ke GitHub `main` sekarang menjadi pemicu auto-deploy Railway.

18. **Pisahkan domain utama dari Railway (17 Desember 2026)**:
   - Custom domain `octatirtainvestment.com` dihapus dari service Railway `octa-cms` agar domain
     utama tetap aman di GitHub Pages (website statis lama) selama Railway masih trial/untuk admin.
   - Domain Railway yang tersisa hanya `https://octa-cms-production.up.railway.app`; `APP_URL` sudah
     menunjuk ke domain Railway tersebut. DNS Cloudflare tidak diubah (tetap A record GitHub Pages).

19. **Tahap 9A — Tema, kerangka, sidebar, header, login admin (18 Desember 2026, menunggu persetujuan)**:
   - Tema Filament khusus di `resources/css/filament/admin/theme.css`, build Vite/Tailwind
     (`package.json`, `vite.config.js`, `npm run build` → `public/build`), font Poppins lokal
     di `public/fonts/` (diekstrak dari mockup; tanpa CDN).
   - `AdminPanelProvider`: `viteTheme`, `darkMode(false)`, `defaultThemeMode(Light)`, font Poppins
     lokal, sidebar 248 px, topbar dan breadcrumb dimatikan; grup navigasi `Isi website`,
     `Perusahaan`, `Pengaturan`; urutan menu disesuaikan mockup. Resource/Page hanya diubah
     label, grup, urutan, dan subjudul tampilan (tanpa ubah model, logika, rute, atau policy).
   - Brand putih di sidebar/login, header halaman forest + garis aksen sage, tombol/tab pil,
     kartu radius 14 px, mode terang saja, fokus keyboard, dan laci sidebar di HP.
   - Verifikasi: `npm run build` sukses; screenshot 1440/390 di
     `docs/screenshot/admin/tahap-a-*.png`; ukuran/warna utama sama dengan mockup (sidebar 248 px
     `#1E4B33`, judul 26 px `#1E4B33`, subjudul 14 px `#66726B`, kartu radius 14 px, tidak ada
     overflow horizontal); console bersih; tes AdminPages/Dashboard/Authorization 11 lulus
     (182 assertion); Pint bersih.
   - Belum dikerjakan: Tahap 9B (dasbor), 9C (halaman daftar), 9D (form, keadaan kosong, HP,
     `public/build` di docs/deploy.md) — menunggu persetujuan.

20. **Tahap 9B — Dasbor admin (18 Desember 2026, menunggu persetujuan)**:
   - `app/Filament/Pages/Dashboard.php` + `resources/views/filament/pages/dashboard.blade.php`: sapaan
     sesuai waktu + tanggal Indonesia, tombol “Lihat website”, aksi cepat (Tulis artikel, Tambah
     mitra, Tambah orang, Ubah kontak) yang hanya tampil sesuai policy yang sudah ada, satu kartu
     ringkasan berisi empat angka (Mitra, Data orang, Tulisan terbit, Draf), dua kolom “Perubahan
     terbaru” (khusus Super Admin, kalimat + waktu) dan “Ubah isi website” (Halaman, Layanan,
     Portofolio, Teks website khusus Super Admin).
   - Nama modul log di tampilan dasbor mengikuti menu: `PersonPlacement` dipetakan ke
     Manajemen/Tim Ahli/Bersertifikat (bukan “Penempatan Orang”), `PageSection` → Halaman,
     `PortfolioImage` → Portofolio; dilakukan di Dashboard tanpa mengubah model `ActivityLog`.
   - `tests/Feature/Admin/DashboardTest.php` disesuaikan dengan teks/markup baru; perilaku hak
     akses tetap diuji (Super Admin melihat log, Editor tidak melihat log/menu Super Admin).
   - Verifikasi: `npm run build` sukses; screenshot `docs/screenshot/admin/tahap-b-dasbor-1440.png`
     dan `tahap-b-dasbor-390.png`; token warna/ukuran sesuai mockup; tidak ada overflow horizontal;
     console bersih; `DashboardTest` + `AdminPagesTest` 6 lulus (158 assertion); Pint bersih.
   - Belum dikerjakan: Tahap 9C (halaman daftar), 9D (form, keadaan kosong, HP, deploy).

21. **Perbaikan dasbor, log aktivitas, halaman, dan unggahan gambar (19 Desember 2026)**:
   - **Bug log aktivitas**: kolom JSON `changes` pada model `ActivityLog` tertimpa properti internal
     Eloquent `$changes` (selalu kosong), sehingga kolom “Perubahan” di menu Log Aktivitas selalu “-”
     dan judul data yang sudah dihapus tampil “#9”. Diganti lewat `getAttribute('changes')`
     (`dataPerubahan()`), ditambah nama orang untuk penempatan orang, nama modul mengikuti menu
     (Manajemen/Tim Ahli/Bersertifikat), label kolom Indonesia, dan ringkasan dipendekkan agar tabel
     log muat tanpa geser ke samping.
   - **Dasbor**: kartu “Perubahan terbaru” dihapus (riwayat tetap ada di menu Log Aktivitas) dan diganti
     kartu “Menunggu terbit” berisi artikel draf/terjadwal dan halaman tambahan yang belum terbit,
     lengkap dengan tombol Ubah. Kartu “Ubah isi website” jadi kisi 2 kolom (Artikel & Blog, Halaman,
     Layanan, Portofolio, plus Menu & Teks website untuk Super Admin) supaya tampilan seimbang.
   - **Halaman bisa tampil di menu**: formulir halaman punya bagian “Tampilkan di menu navigasi”
     (centang Menu header/Footer). `PageForm::simpanMenu()` membuat/menampilkan item menu untuk halaman
     itu, atau menyembunyikannya saat centang dimatikan. `SiteChrome::menu()` juga menyembunyikan menu
     yang menunjuk halaman belum terbit/di Sampah. Tabel Halaman mendapat kolom “Di menu”.
   - **Unggahan gambar**: semua field gambar memakai `imageEditor()` (potong, putar, ubah lebar/tinggi
     px) lewat `ImageUpload::plain()`. Batas ukuran tetap 50 MB dihapus: `ImageUpload::maxKb()` dan
     aturan unggah sementara Livewire mengikuti batas PHP server (mis. 64 MB → 62 MB), pesan dan teks
     bantuan memakai angka itu. `ImageOptimizer` tetap mengecilkan gambar > 1920 px.
   - **Ganti gambar di halaman Ubah**: bug Filament 5.12.6 membuat unggahan baru terhapus saat field sudah
     berisi gambar. Diperbaiki dengan upgrade `filament/filament` 5.12.6 → **5.12.7** (aset Filament
     dipublikasikan ulang; `composer.lock` ikut berubah). Sekalian `guzzlehttp/guzzle` 8.8.0 → 8.8.1
     (penutup temuan keamanan `composer audit`; sekarang 0 advisory).
   - **Lain-lain**: `config/livewire.php` batas unggah sementara dinamis; `AudioUpload` teks bantuan
     ganti-berkas disesuaikan; `ActivityLogsTable` waktu tanpa detik agar kolom muat.
   - Tes: `DashboardTest`, `ActivityLogTest`, `PageResourceTest` diperbarui/ditambah (menu halaman,
     judul & ringkasan log). `npm run build` sukses, Pint bersih, seluruh tes SQLite + MariaDB lulus.
   - Catatan uji manual: unggah gambar 43,8 MB berhasil (tersimpan 1920×1440, 838 KB), editor ukuran
     memotong 800×600 → 400×600, halaman baru “Karier QA” tampil di menu header & footer serta di
     `/halaman/karier-qa`; data uji dihapus kembali.
   - **Unggahan gagal di komputer sendiri (19 Des 2026)**: pesan “Berkas gagal diunggah…” muncul walau
     berkas cuma 128 KB. Penyebabnya folder sementara PHP saat server dijalankan dari `jalankan.bat`
     ternyata `C:\WINDOWS` (tidak bisa ditulis), sehingga PHP tidak bisa menyimpan berkas unggahan
     sementara (error upload 6). Perbaikan: (a) `jalankan.bat` membuat `storage\app\php-tmp`, mengisi
     `TEMP`/`TMP`, dan menjalankan PHP dengan `-d upload_tmp_dir=… -d sys_temp_dir=…`; (b)
     `D:\tools\php83\php.ini` diberi `upload_tmp_dir` + `sys_temp_dir` = `D:\tools\php83\tmp` (cadangan
     bila server dijalankan lewat `php artisan serve`); (c) pesan `validation.uploaded` di `lang/id.json`
     kini menyebut “mulai ulang server lewat jalankan.bat”, dan batas di pesan `validation.max.file`
     diperbarui ke 62 MB. Diuji: unggah PNG 472 KB bernama “Cuplikan layar 2026-12-19 091500.png”
     berhasil lewat server dari `jalankan.bat` maupun `php artisan serve`.

22. **Tampilan website lokal disamakan dengan `https://octatirtainvestment.com` (20 Des 2026)**:
   - **Cara membandingkan**: 8 halaman `.com` (`index, tentang, Manajemen, tim_ahli, layanan,
     portofolio, blog, hubungi`) diunduh, lalu dibandingkan dengan halaman lokal lewat (a) teks
     terlihat (DOM tanpa script/style), (b) isi blok `<style>`, dan (c) screenshot Edge headless
     1440 px. Simpan bukti di `.freepi/screenshots/banding/`.
   - **Halaman Blog kembali ke tampilan `blog.html` lama**: `resources/views/public/blog.blade.php`
     ditulis ulang — artikel panjang penuh di dalam kartu putih (`section.max-w-4xl` + `article.blog-card`),
     tanpa tab Semua/Artikel/Blog, tanpa kotak cari, tanpa tanggal dan tanpa tautan “Baca selengkapnya”.
     Judul artikel tidak diulang bila sama dengan judul halaman (persis seperti blog.html lama).
     Keadaan kosong, paginasi, dan tulisan “Halaman x dari y” tetap ada.
   - **Urutan tulisan** di `/blog` sekarang mengikuti website lama: `orderBy('published_at')` lalu
     `orderBy('id')` (tulisan yang lebih dulu dibuat tampil di atas), bukan terbaru dulu. Diubah di
     `BlogController::index()`.
   - **Keterangan logo mitra**: migrasi `2026_12_20_000019_add_caption_to_partners_table` menambah kolom
     JSON `caption` di `partners`; `Partner` memakai `HasTranslations` + cast `array`; `PartnerForm`
     mendapat tab dwibahasa “Keterangan di samping logo (opsional)” (`Textarea`, maks 120 huruf, Enter =
     baris baru); `home.blade.php` menampilkan `<span class="ml-2 text-[10px] leading-[1.35] text-gray-700">`
     dengan `nl2br()`. Data lama: BAIS = “Badan / Intelijen / Strategis” (dari `index.html` lama),
     ditambahkan ke `database/seeders/data/partners.json` dan diisi ke database kerja.
   - **Teks Website dirapikan**: 7 label yang tidak terpakai lagi (`blog.semua`, `blog.cari`,
     `blog.cari_placeholder`, `blog.cari_label`, `blog.pilih_tipe`, `blog.filter_kategori`,
     `blog.semua_kategori`) dihapus dari `Teks::DEFAULTS`/`LABELS` beserta 7 baris `settings` di database
     kerja. `blog.artikel`, `blog.blog`, `blog.baca_selengkapnya` tetap dipakai kartu artikel terkait di
     halaman detail. Total teks website 45 → **38**; total settings 58 → **51**.
   - **Tes**: `PublicBlogTest` disesuaikan (hapus pemeriksaan tab, daftar `/blog` kini memuat isi penuh,
     label bahasa Inggris tanpa “Search posts”), `TeksWebsiteTest` 2 tes disesuaikan, `SeederTest`
     jumlah settings 51, dan tes baru `PartnerResourceTest::test_keterangan_di_samping_logo_tampil_bertingkat_di_beranda`.
     Hasil: **301 lulus (2.699 assertion)** di SQLite in-memory dan **301 lulus (2.699 assertion)** di
     MariaDB `octa_cms_test`; `pint --test` bersih.
   - **Sisa perbedaan yang disengaja (menunggu keputusan pemilik)**: menu “Tentang Kami” (lokasi) vs
     “Tentang” (`.com`, hanya di 6 halaman dalam), label menu HP “Blog & Artikel” vs “Blog&Artikel”,
     “Board of Director” vs “Board Of Director”, “STP, WWTP” vs “STP,WWTP”, dan © 2026 otomatis vs
     © 2025 statis di `.com`.

23. **Halaman login & daftar dibuat lebih hidup dan beranimasi (23 Des 2026)**:
   - Panel kiri kini menjadi panggung brand: logo Octa dalam bingkai kaca dengan dua cincin
     denyut, nama perusahaan + label “Panel Manajemen Konten”, pil “Sistem Aktif”, judul dua baris
     dengan efek kilau gradasi, subjudul “Water Engineering & Environmental Solution”, deskripsi,
     kisi 6 modul (Konten Website, Artikel & Blog, Media & Unggahan, Mitra & Tim Ahli, Akses
     Terkontrol, Log Aktivitas), ticker modul berjalan, dan footer “Koneksi terenkripsi”.
   - Latar panel kiri beranimasi: aurora bergerak, sorot cahaya menyapu, gelembung air naik,
     tiga lapis gelombang berjalan, dan watermark logo besar yang bergerak halus mengikuti kursor.
   - Panel kanan: kartu login dengan garis aksen gradasi berjalan, efek kaca, latar titik + cincin
     dekoratif, kolom email/kata sandi berikon (amplop & gembok) dan placeholder berbahasa Indonesia,
     tombol “Masuk” dengan kilau saat disentuh kursor. Semua animasi berhenti bila pengguna memilih
     “kurangi gerakan” (prefers-reduced-motion).
   - Berkas: `app/Filament/Auth/Pages/Login.php`, `resources/views/filament/auth/layout.blade.php`,
     `resources/views/filament/partials/auth-brand-panel.blade.php`,
     `resources/css/filament/admin/auth.css` (diimpor dari `theme.css`), `public/build` diperbarui.
   - Verifikasi: `npm run build` sukses; screenshot Edge headless 1440x900, 1024x768, 768x1024,
     390x844 (login dan daftar) tanpa overflow horizontal dan tanpa elemen terpotong; tes
     `AdminAccessTest` 11 lulus (56 assertion) di SQLite dan MariaDB, seluruh tes SQLite
     304 lulus (2.723 assertion); Pint bersih.
   - **Penyederhanaan (23 Des 2026)**: pendaftaran mandiri dihapus seluruhnya (`Register.php`,
     `register.blade.php`, `PendingRegistrationResponse.php`, `->registration(...)` di panel) dan
     tautan “Daftar sekarang” hilang; `/admin/register` mengembalikan 404. Teks “Sistem Aktif”, “Panel Admin CMS”, “Sistem CMS internal · akses terbatas”, dan
     “Koneksi terenkripsi” di
     panel kiri dan “Koneksi aman” di kartu login dihapus. Tes `AdminAccessTest` kini 9 lulus
     (40 assertion); `npm run build` sukses dan screenshot 1440x900 serta 390x844 bersih.
   - **Poles akhir (23 Des 2026)**: cincin cahaya berputar di sekeliling logo, sorotan kursor pada
     kartu login, kartu sedikit terangkat saat disentuh kursor, font kolom 16px di HP (mencegah
     zoom otomatis Safari iOS), jarak aman layar berlekuk, kontras placeholder & tagline dinaikkan,
     serta favicon panel memakai logo Octa. `npm run build` sukses; tes `AdminAccessTest` 9 lulus.
   - **Polesan UX login (23 Des 2026)**: kartu bergetar halus saat login gagal, peringatan
     “Caps Lock sedang aktif” muncul di bawah kolom kata sandi, kartu meredup dengan indikator
     tombol saat memeriksa kredensial (transisi halus sebelum masuk dasbor), dan fokus keyboard
     pada tautan/tombol/kotak centang diperjelas. Semua animasi tetap berhenti bila pengguna
     memilih kurangi gerakan. Diuji lewat emulasi browser: status memeriksa aktif lalu kembali
     normal + bergetar saat gagal, peringatan Caps Lock tampil.

24. **Animasi sambutan setelah login berhasil di dasbor (23 Des 2026)**:
   - `Login::authenticate()` mengisi flash sesi `octa_welcome` saat login berhasil. Dasbor membaca
     flash itu dan menampilkan overlay layar penuh: logo Octa dalam bingkai kaca dengan cincin
     cahaya berputar, percikan cahaya, centang hijau, pil “Login Berhasil”, sapaan nama pengguna,
     progress bar berjalan, dan latar aurora/gelombang. Overlay memudar sendiri setelah ±3 detik.
   - Setelah overlay hilang, isi dasbor masuk bergantian (judul, tombol aksi, kartu ringkasan,
     kartu daftar) dan angka ringkasan berhitung naik dari 0 ke nilai aslinya. Berlaku di desktop
     dan HP; animasi nonaktif bila pengguna memilih kurangi gerakan.
   - Berkas: `app/Filament/Auth/Pages/Login.php`, `resources/views/filament/pages/dashboard.blade.php`,
     `resources/css/filament/admin/dashboard.css` (diimpor dari `theme.css`), `public/build` diperbarui.
   - Verifikasi: alur login nyata lewat browser headless pada 1440x900 dan 390x844 — overlay tampil,
     teks lengkap dan tidak terpotong, hilang setelah ±3 detik, dasbor tampil normal, angka berhitung
     naik; `AdminAccessTest` + `DashboardTest` 13 lulus (89 assertion); Pint bersih.

25. **Penyempurnaan UI/UX dasbor (23 Des 2026)**:
   - Kartu ringkasan (Mitra, Data orang, Tulisan terbit, Draf) kini punya ikon dan aksen warna
     lembut masing-masing, garis aksen bawah saat disentuh kursor, dan ikon sedikit membesar.
   - Kartu “Menunggu terbit” mendapat badge jumlah item dan keadaan kosong berikon centang.
   - Baris tanggal di kepala dasbor menampilkan “Login terakhir” (dari `users.last_login_at`);
     di layar sempit turun ke baris sendiri tanpa tanda pemisah menggantung.
   - Interaksi halus: tombol aksi sedikit terangkat saat disentuh kursor, kartu menampilkan bayangan
     lembut saat hover, dan panah pada daftar “Ubah isi website” bergeser ke kanan.
   - Ukuran ikon & angka kartu ringkasan disesuaikan di HP agar tetap muat dua kolom.
   - Verifikasi: screenshot login nyata 1440x900 dan 390x844 bersih tanpa overflow; tes
     `DashboardTest` + `AdminAccessTest` 13 lulus (89 assertion); `npm run build` sukses; Pint bersih.

26. **Tahap A (sinkronisasi bagian halaman) & Tahap B (UX admin) (29 Des 2026)**:
   - **Blok tunggal per halaman**: `PageSection` kini punya daftar `SINGLETON_BY_PAGE` (Beranda: hero, teks,
     orang bersertifikat, mitra; Manajemen/Tim Ahli: daftar orang; Portofolio: daftar portofolio; Layanan:
     daftar layanan; Blog: daftar artikel & kartu co-founder; Hubungi Kami: kartu kontak). Blok kedua untuk
     jenis yang sama ditolak di model (`ValidationException`) dan di form admin (opsi dinonaktifkan + pesan
     jelas). `displayed()` menyaring data kembar lama; `isAktifTampil()` menentukan status nyata di website.
   - **Duplikat lama tidak dihapus**: migrasi `2026_12_29_000021_nonaktifkan_bagian_kembar.php` hanya
     mengubah `is_visible` menjadi false untuk blok kembar (urutan `sort_order, id`), data tetap ada dan
     bisa dilihat/dipulihkan admin. Saat blok kembar dinyalakan, blok lain sejenis disembunyikan (bukan
     dihapus) agar yang diedit admin pasti yang tampil. `down()` sengaja tidak mengembalikan duplikat.
   - **Beranda mengikuti urutan admin**: `resources/views/public/home.blade.php` merender bagian lewat
     loop `$sections` sesuai `sort_order` (bukan urutan tetap hero→teks→sertifikat→mitra). Markup, kelas,
     animasi, modal gambar, dan perilaku lama dipertahankan. `PublicPageController` dan `BlogController`
     memakai `PageSection::displayed()`.
   - **Admin bagian halaman**: form menonaktifkan jenis blok tunggal yang sudah dipakai, default ke jenis
     yang tersisa, dan memberi pesan bila semua jenis sudah ada; tombol **Tambah bagian** nonaktif bila
     semua jenis sudah ada. Tabel bagian menampilkan badge status **Tampil di website / Disembunyikan /
     Tidak tampil (kembar) / Di sampah**. Seeder halaman tidak membuat ulang blok tunggal setelah admin
     mengubah urutan atau menyembunyikannya.
   - **UX admin**: panel mengaktifkan `unsavedChangesAlerts()` (peringatan bila meninggalkan halaman
     sebelum menyimpan). Tombol **Simpan dan Lihat Website** ditambahkan pada halaman Ubah Halaman,
     Layanan, Portofolio, Artikel, Mitra, Sertifikat, serta halaman kustom **Umum & Kontak** dan
     **Teks Website** (menyimpan dulu, lalu membuka beranda/halaman publik; draf artikel membuka pratinjau;
     data belum terbit hanya disimpan). Halaman kustom memakai `HasUnsavedDataChangesAlert` dan
     mengingat ulang data setelah simpan agar peringatan hilang.
   - **Audit teks literal Blade**: empat label tombol bahasa (ID/EN di menu atas dan Indonesia/English di
     menu HP) dipindahkan ke **Teks Website** (`umum.bahasa_kode_id`, `umum.bahasa_kode_en`,
     `umum.bahasa_nama_id`, `umum.bahasa_nama_en`). Total teks website 38 → **42**; total settings
     51 → **55**. Teks lain di halaman publik sudah berasal dari database; tidak ada perubahan desain.
   - **Berkas diubah**: `app/Models/PageSection.php`, `app/Filament/Resources/Pages/Schemas/SectionForm.php`,
     `app/Filament/Resources/Pages/RelationManagers/SectionsRelationManager.php`,
     `app/Filament/Concerns/HasSaveAndViewWebsite.php` (baru),
     `app/Filament/Resources/Pages/Pages/EditPage.php`,
     `app/Filament/Resources/Services/Pages/EditService.php`,
     `app/Filament/Resources/Portfolios/Pages/EditPortfolio.php`,
     `app/Filament/Resources/Posts/Pages/EditPost.php`,
     `app/Filament/Resources/Partners/Pages/EditPartner.php`,
     `app/Filament/Resources/Certificates/Pages/EditCertificate.php`,
     `app/Filament/Pages/UmumKontak.php`, `app/Filament/Pages/TeksWebsite.php`,
     `app/Providers/Filament/AdminPanelProvider.php`, `app/Support/Teks.php`,
     `app/Http/Controllers/PublicPageController.php`, `app/Http/Controllers/BlogController.php`,
     `resources/views/public/home.blade.php`, `resources/views/layouts/public.blade.php`,
     `database/seeders/PageSeeder.php`,
     `database/migrations/2026_12_29_000021_nonaktifkan_bagian_kembar.php` (baru),
     `docs/teks-website.md`, tes terkait (`PageResourceTest`, `PublicPageTest`, `SeederTest`,
     `UmumKontakTest`, `TeksWebsiteTest`).
   - **Verifikasi**: `php artisan test --compact` (SQLite in-memory) **315 lulus, 2.798 assertion**;
     `vendor/bin/phpunit -c phpunit.mariadb.xml` (MariaDB `octa_cms_test`) **315 lulus, 2.798 assertion**;
     `vendor/bin/pint --test` bersih; `php artisan view:cache` berhasil (tidak ada Blade yang rusak).
   - **Deploy**: tidak ada env var baru dan tidak ada perubahan skema kolom; cukup `php artisan migrate`
     (menjalankan migrasi perapian duplikat) lalu `php artisan config:clear`. Tahap C (Render: database
     permanen, storage permanen, backup) **belum dikerjakan** dan menunggu pilihan database/storage serta
     info layanan Render dari pemilik.

27. **Tahap C (optimasi production & deployment Render) (29 Des 2026)**:
   - **Database permanen**: `App\Support\ProductionConfig` memeriksa konfigurasi production saat
     aplikasi boot (`APP_KEY`, `APP_DEBUG=false`, `APP_URL` https non-localhost, `DB_CONNECTION` bukan
     SQLite, host/database/user/password terisi baik langsung maupun lewat `DB_URL`, `MEDIA_DISK` dikenal
     dan kredensial R2 lengkap atau folder lokal bisa ditulis, `SESSION_DRIVER` bukan `array`). Perintah
     baru `php artisan octa:config-check` menampilkan daftar masalah dengan rapi dan dipanggil `start.sh`
     sebelum menyentuh database. `config/app.php` memakai fallback `RENDER_EXTERNAL_URL`.
   - **Migrasi aman multi-instance**: perintah `php artisan octa:migrate --force` memakai advisory lock
     PostgreSQL (`pg_try_advisory_lock`) atau `GET_LOCK` MariaDB/MySQL; `start.sh` menjalankannya tanpa
     seeder. Migrasi `000016` dan `000017` diperbaiki agar kompatibel PostgreSQL (`cast(? as json)`).
     `config/database.php` mempertahankan dukungan MySQL/MariaDB, menambah koneksi `pgsql` dengan
     `DB_SSLMODE`, dan `DB_URL` tetap didukung. Seeder tidak dijalankan otomatis saat deploy.
   - **Media permanen**: `config/media.php` (`MEDIA_DISK`, default `uploads`), disk `r2` (driver `s3`,
     `league/flysystem-aws-s3-v3`) di `config/filesystems.php`, helper terpusat `App\Support\Media`
     (disk aktif, URL lokal/R2, normalisasi path lama `/uploads/`, gambar pengganti
     `public/images/media-placeholder.svg`, penulisan ulang URL `/uploads/...` di isi artikel hanya
     saat disk awan). Semua form/tabel unggahan admin (gambar, video, audio, lampiran artikel,
     pratinjau) memakai disk aktif; disk sementara Livewire tetap `local`. Perintah
     `php artisan octa:media-migrate {--dry-run} {--source=} {--disk=} {--force}` menyalin media lama
     ke R2 dengan verifikasi ukuran+MD5, idempoten, tidak menimpa tanpa `--force`, tidak menghapus
     sumber, dan tidak berjalan otomatis saat deploy.
   - **Docker/Render**: `Dockerfile` ditambah `libpq-dev` + `pdo_pgsql`, build multi-stage (vendor,
     aset Vite, runtime), `filament:assets`, permission `storage`/`bootstrap/cache`/`public/uploads`,
     aset Vite tersedia di image. `start.sh` mengikuti `PORT`, memeriksa konfigurasi, menjalankan
     migrasi terkunci, cache production, dan Apache foreground (log terbaca di Render Logs).
     `docker/apache-vhost.conf` mengarah ke `public/`, memblokir eksekusi PHP di uploads, cache aset
     build/upload; `docker/php.ini` menulis error ke stderr; `.dockerignore` diperbarui; `render.yaml`
     ditambahkan (web service Docker, health check `/up`, env placeholder tanpa secret, PostgreSQL
     contoh paket free, R2, `TRUSTED_PROXIES=*`, tanpa seeder otomatis).
   - **Trusted proxy & HTTPS**: `config/trustedproxy.php` (`TRUSTED_PROXIES`, default kosong/tidak
     memercayai proxy), middleware `TrustProxies` bawaan membaca config tersebut; `URL::forceScheme('https')`
     di production. Sesi/cache disarankan `database` (tabel `sessions`/`cache` sudah ada).
   - **Google Maps & media sosial**: halaman admin **Umum & Kontak** sekarang mengelola URL Instagram,
     Facebook, LinkedIn, TikTok (YouTube dan WhatsApp memakai pengaturan lama, tanpa duplikasi), URL
     Google Maps, URL embed Google Maps, dan sakelar tampil/sembunyi peta. Validasi URL http/https,
     whitelist domain Google Maps (tautan & embed `/maps/embed`), HTML iframe mentah ditolak. Footer
     menampilkan ikon sosial hanya yang terisi; halaman Hubungi Kami menampilkan peta (iframe dari URL
     tervalidasi), alamat, dan tombol "Buka Lokasi di Google Maps" hanya bila sakelar aktif. Tautan
     WhatsApp kosong tidak lagi dirender (`href="https://wa.me/"` dihilangkan). Desain/warna/animasi
     dipertahankan.
   - **Dokumentasi**: `docs/deployment-render.md`, `docs/database-production.md`, `docs/storage-r2.md`,
     `docs/backup-restore.md`, `docs/troubleshooting-render.md`, `.env.example` (semua variabel baru,
     hanya placeholder).
   - **Tes baru**: `tests/Feature/MediaStorageTest.php` (pemilihan disk via config, URL lokal/R2 tanpa
     membocorkan kredensial, media lama, fallback, penulisan ulang URL artikel, upload gambar/video/audio
     ke R2 palsu, migrasi media dry-run/idempoten/konflik/`--force`/verifikasi/tidak menghapus sumber),
     `tests/Feature/GoogleMapsSocialTest.php` (simpan dari admin → tampil di landing/Hubungi Kami,
     ikon kosong tersembunyi, peta disembunyikan tanpa menghapus data, validasi URL & iframe, data
     berbahaya di database tidak dirender), `tests/Feature/ProductionConfigTest.php` (konfigurasi
     production valid/tidak valid, `DB_URL` PostgreSQL, `octa:config-check`, `/up`, `octa:migrate`
     berulang), `tests/Feature/PostgresCompatibilityTest.php` (konfigurasi pgsql/SSL/`DB_URL`, migrasi
     JSON sadar driver, tes integrasi opsional yang dilewati bila `pdo_pgsql`/`PG_TEST_DB` tidak ada),
     `tests/Feature/CacheInvalidationTest.php` (perubahan admin dari halaman Umum & Kontak langsung tampil di
     landing page setelah refresh, cache pengaturan dibersihkan saat simpan/hapus, terbaca juga dengan
     `CACHE_STORE=database`, URL media ikut berubah saat gambar diganti sehingga cache browser tidak menahan).
   - **Verifikasi aktual (29 Des 2026)**: `php artisan test --compact` (SQLite in-memory) **349 tes: 348 lulus,
     1 dilewati** (tes integrasi PostgreSQL karena `pdo_pgsql` tidak terpasang), 3.047 assertion;
     `vendor/bin/phpunit -c phpunit.mariadb.xml` (MariaDB 10.4 `octa_cms_test`, XAMPP) **349 tes: 348 lulus,
     1 dilewati** — sama-sama 3.047 assertion; `vendor/bin/pint --test` bersih (250 berkas);
     `php artisan config:cache`, `route:cache`, `view:cache` berhasil (lalu cache dibersihkan);
     `npm run build` sukses (Vite 871 ms); `php artisan octa:config-check` gagal dengan pesan jelas pada .env
     lokal (seharusnya begitu), `octa:media-migrate --help` menampilkan opsi `--dry-run/--source/--disk/--force`.
   - **Verifikasi lanjutan (29 Des 2026, Docker Desktop di komputer pengembangan)**:
     `docker build -t octa-cms .` **berhasil** (multi-stage: vendor, aset Vite, runtime PHP 8.3.27);
     container produksi dijalankan dengan MariaDB 10.11 + `APP_ENV=production` + `MEDIA_DISK=uploads`:
     `octa:config-check` lolos, `octa:migrate` menjalankan semua migrasi (termasuk dua migrasi JSON),
     `config:cache`/`route:cache`/`view:cache` sukses, Apache mendengarkan `PORT=8080`, `/up` → **200**,
     `/` → 200 setelah `db:seed` (seeder tidak jalan otomatis saat start), `/admin` → 302 (login).
     Seluruh tes dijalankan di container PHP 8.3.27 dengan ekstensi lengkap: **SQLite in-memory 349 tes
     (3.047 assertion, 1 dilewati)**, **MariaDB 10.11 (`phpunit.mariadb.xml`) 349 tes lulus 1 dilewati**,
     **PostgreSQL 16 (database uji `octa_cms_test`, `DB_CONNECTION=pgsql`) 349 tes lulus 1 dilewati**,
     dan tes integrasi `PostgresCompatibilityTest` (3 tes, 27 assertion) lulus saat
     `PG_TEST_DB=octa_cms_test` diisi. `pint --test` bersih (251 berkas), `npm run build` sukses.
   - **Perapian pasca-verifikasi**: `database/seeders/SuperAdminSeeder.php` tidak lagi memanggil `env()`
     langsung tetapi lewat `config/admin.php` (`ADMIN_EMAIL`, `ADMIN_PASSWORD`), supaya tetap benar saat
     `config:cache` aktif; `tests/Feature/SuperAdminSeederTest.php` ikut disesuaikan. Pesan galat seeder
     menyebut Environment Variables (Render), bukan hanya `.env`.
   - **Belum bisa diuji (menunggu hosting/kredensial)**: deploy nyata ke Render, koneksi ke database
     production Render, upload/unduh nyata ke Cloudflare R2 (kredensial tidak tersedia), migrasi data
     production (menunggu persetujuan pemilik), uji browser ulang terhadap instance Render.
   - **Status**: kode, konfigurasi, dokumentasi, dan tes lokal selesai; deployment aktual berstatus
     **MENUNGGU KONFIGURASI HOSTING** (akun Render, database production, bucket R2, domain).

## Menyambungkan CMS ke website utama (31 Des 2026)

Masalah pemilik: menambah anggota baru di panel admin CMS tidak mengubah
`https://octatirtainvestment.com`. Penyebabnya, website utama (halaman statis di GitHub Pages)
selama ini membaca data dari API lama `api.octatirtainvestment.com`, bukan dari CMS ini.

Yang dikerjakan:

- `app/Http/Controllers/PublicApiController.php` + rute `GET /api/public/{tabel}` di
  `routes/web.php`: data JSON publik (settings, pages, page_sections, menu_items, services,
  partners, certificates, people, person_placements, posts, portfolios, portfolio_images)
  dengan bentuk jawaban sama seperti API lama (`{ "data": [...] }`, `lang=id|en`, `limit`,
  `page`, header `Access-Control-Allow-Origin: *`, tanpa cache).
- Halaman statis di repo `Octatirtainvestment` (`website.js`) sekarang membaca dari
  `https://octa-cms-production-fe2ac0ac.up.railway.app`, dan `/admin` di domain itu
  dialihkan ke panel admin CMS (`/admin`). Panel statis lama tidak dipakai lagi.
- Alur admin diperbaiki: formulir Data Orang diberi pemberitahuan bahwa orang harus
  ditempatkan; setelah Data Orang disimpan muncul tombol "Tempatkan di Manajemen / Tim Ahli /
  Bersertifikat" yang membawa `?person=ID` sehingga orangnya langsung terpilih di formulir
  penempatan (`BaseCreatePlacement::mount`).
- Tes: `tests/Feature/PublicApiTest.php` (6 tes) dan
  `tests/Feature/Admin/TambahOrangKeWebsiteTest.php` (alur admin → data JSON website).
- Verifikasi: `php artisan test --compact` **354 lulus, 1 dilewati** (tes PostgreSQL);
  `vendor/bin/pint --test` bersih (254 berkas); endpoint live dicek dengan `curl` di Railway
  (12 tabel, jumlah baris sama dengan API lama); halaman `tim_ahli.html`, `Manajemen.html`,
  `blog.html`, `index.html` diuji lokal dengan sumber data CMS dan tampil benar.

## Catatan lingkungan

- Root proyek (Laravel): `octa-cms/` (berisi `AGENTS.md`, `README.md`, `jalankan.bat`, `docs/`,
  `legacy/`, plus `app/`, `config/`, `database/`, `public/`, `routes/`). `docs/prompt-opencode.md` ada di
  dalam `docs/`. Website lama hanya ada di `legacy/` (folder lama di luar proyek tidak dipakai).
- Versi terpasang: Laravel 13.48.0, Filament 5.12.7 (19 Des 2026; sebelumnya 5.12.6), PHP 8.3.37 portable (`D:\tools\php83\php.exe`),
  Composer 2.9.5, `laravel/boost` ^2.11 (dev).
- `.env` dan `vendor/` diabaikan oleh `.gitignore` di root proyek; jangan pernah di-commit.
- Konfigurasi terpasang: DB `mysql`/`octa_cms`, `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=en`,
  timezone `Asia/Jakarta`, `MAIL_MAILER=log`, `QUEUE_CONNECTION=sync`, disk `uploads` =
  `env('UPLOADS_ROOT', public_path('uploads'))` dengan URL relatif `/uploads` dan visibilitas `public`.
  `config/filament.php` → `default_filesystem_disk = uploads`. Batas PHP lokal: `upload_max_filesize=64M`,
  `post_max_size=80M`, `max_execution_time=180`, `memory_limit=512M` (`D:/tools/php83/php.ini` dan `jalankan.bat`).
- Panel: `/admin`, brand logo ikon hijau `public/images/logo-octa.png` + nama lengkap dari pengaturan
  `company_name` (`PT. OCTA TIRTA INVESTMENT`), warna utama `#1E4B33`, halaman profil `/admin/profile`,
  lupa password `/admin/password-reset/request`.
- Akun Super Admin pertama dibuat seeder dari `ADMIN_EMAIL` + `ADMIN_PASSWORD` di `.env` (password lokal
  ada di `.env`, tidak ditulis di dokumen).
- `php artisan test` memakai SQLite in-memory (diatur di `phpunit.xml`), bukan database kerja.
- Tes MariaDB memakai `vendor/bin/phpunit -c phpunit.mariadb.xml` dengan database terpisah `octa_cms_test`;
  jalankan `php artisan config:clear` lebih dulu. Database kerja `octa_cms` tidak boleh disentuh tes.
