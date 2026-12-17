# Audit Legacy: Website PT. Octa Tirta Investment

> **Catatan arsip:** dokumen ini adalah laporan Tahap 0. Pada saat audit, folder `legacy/` masih
> kosong dan salinan website lama ada di root repo. Sekarang salinan website lama sudah ada di
> folder `legacy/` proyek `octa-cms/`; temuan di bawah dipertahankan sebagai catatan sejarah.

Hasil Tahap 0 · disusun dari pembacaan file HTML/CSS/JS dan pemeriksaan daftar file `Images/`.
Tidak ada file `legacy/` yang diubah.

## 0. Catatan Letak File (baca dulu)

- Folder `legacy/` **hanya berisi `BACA-SAYA.txt`** (91 byte). Isinya: "Salin semua isi public_html website lama ke folder ini."
  Jadi **`legacy/` masih kosong**; website lama yang sebenarnya ada di **root repo**: `index.html`,
  `tentang.html`, `Manajemen.html`, `tim_ahli.html`, `portofolio.html`, `layanan.html`, `blog.html`,
  `hubungi.html`, `blog` (tanpa ekstensi), `Images/`, `favicon.ico`, `CNAME`, `LICENSE`.
- Semua temuan di bawah diambil dari root repo + `Images/`.
- Saat audit, `docs/` berada di folder proyek sementara (sekarang `octa-cms/docs/`). `docs/keputusan.md` dan `docs/progress.md` belum ada saat itu.
- Tidak ada `<meta name="description">` di satu halaman pun.
- Semua rujukan gambar diverifikasi dengan pencocokan **case-sensitive** terhadap isi folder.

---

## 1. Daftar Halaman, CSS, JS, Font, Gambar, Video, Audio

### 1.1 Halaman (8 HTML + 1 fragmen)

| File | `<title>` (baris 7) | Isi utama |
|---|---|---|
| `index.html` | PT. Octa Tirta Investment \| Water Engineering & Environmental Solution | Hero slider, Portofolio (5 paragraf), 4 kartu sertifikat + lightbox, 12 logo mitra |
| `tentang.html` | PT. Octa Tirta Investment \| Tentang Kami | Profil + 5 kartu: Manajemen, Misi, Etika Kerja, Inovasi, Keberlanjutan |
| `Manajemen.html` | Manajemen • PT. Octa Tirta Investment | 5 kartu orang dalam 1 grid 3 kolom |
| `tim_ahli.html` | Tim Ahli • PT. Octa Tirta Investment | 3 kartu orang |
| `portofolio.html` | Portofolio • PT. Octa Tirta Investment | 1 proyek SWRO: 2 kartu, galeri 4 gambar, 1 diagram WWTP, tabel SWRO vs BWRO |
| `layanan.html` | Layanan • PT. Octa Tirta Investment | 5 kartu layanan (Perizinan selebar 2 kolom) |
| `blog.html` | Blog & Artikel • PT. Octa Tirta Investment | **2 artikel** + bagian **CO-FOUNDERS** (2 orang, 8 paragraf) |
| `hubungi.html` | Hubungi Kami • PT. Octa Tirta Investment | 3 kartu: YouTube, WhatsApp, Email |
| `blog` (tanpa ekstensi) | — | Fragmen HTML 2.100 byte: grid 3 kartu artikel contoh. Tidak ditautkan dari halaman mana pun |

### 1.2 CSS
- **0 file `.css`.** Semua CSS ada di dalam satu blok `<style>` per halaman:
  `index.html` 402 baris, `portofolio.html` 293, `tentang.html` 279, `Manajemen.html` 274,
  `tim_ahli.html` 270, `hubungi.html` 256, `blog.html` 249, `layanan.html` 232.
- Variabel warna sama di 8 halaman (`index.html:24-30`): `--sage-dark:#7CA377`, `--sage-border:#edf1ef`,
  `--sage-text:#ffffff`, `--sage-light:#E9F5EB`, `--forest:#1E4B33` — cocok dengan `design-brief.md`.
- Kelas khusus per halaman: `.card-premium/.card-img-double` (index), `.team-card/.role-badge` (Manajemen),
  `.team-card/.major-badge` (tim_ahli), `.content-card/.card-icon` (tentang), `.porto-card/.list-check/.table-porto`
  (portofolio), `.service-card` (layanan), `.blog-card/.founder-card` (blog), `.contact-card/.contact-icon` (hubungi).
- **CSS mati**: `.img-gallery` dan `.img-item` (`portofolio.html:207-240`) tidak dipakai lagi di HTML.

### 1.3 JS
- **0 file `.js`.** Semua `<script>` inline: 4 blok per halaman (Scroll Animation, Translation System,
  Mobile Menu, Music Persist); `index.html` 6 blok (tambah Hero Slider + Image Modal).
- **1 skrip eksternal**: Tailwind Play CDN `https://cdn.tailwindcss.com` (`index.html:13`, sama di 8 halaman).
  Seluruh utility dihitung di browser saat halaman dibuka — bukan CSS statis.

### 1.4 Font
- **0 file font lokal.** `Poppins` 300/400/500/600/700 dari Google Fonts (`index.html:10`), tanpa fallback lokal.

### 1.5 Gambar (43 file; folder `Images/` total 47 MB)
- `Images/` (24): `1.jpeg`, `2.jpeg`, `3.jpeg`, `9.PNG`, `a1.png`, `bg1.jpeg`, `bg2.jpg`, `co-founder.jpeg`,
  `darma.jpeg`, `flow 1.jpeg`, `flow 2.jpeg`, `Ignatius .png`, `Logo.png`, `logo octa tirta.png`,
  `logo white.png`, `obat.jpg`, `OCTA TIRTA INVESTMENT.png`, `porto mesin.jpeg`, `porto 3 mesin.jpeg`,
  `porto 4 mesin.jpeg`, `porto2 mesin.jpeg`, `timbal.jpeg`, `WASTE WATER TREATMENT PLANT.png`, `wisnu.jpeg`
- `Images/Card/` (6): `1.jpeg`, `2.jpeg`, `3.jpeg`, `4.jpeg`, `t3.png`, `wisnu.jpeg`
- `Images/mitra/` (13): `BAIS.png`, `BIM.png`, `ESDM.svg`, `Kementrian.png`, `al.png`, `bca.png`,
  `iacpi-removebg-preview.png`, `image__4_-removebg-preview.png`, `itb.png`, `kementrian pendidikan.png`,
  `man.jpg`, `mandiri.png`, `octa mitra.jpeg`
- **Tidak dirujuk halaman mana pun**: `Logo.png`, `logo octa tirta.png`, `OCTA TIRTA INVESTMENT.png`,
  `mitra/man.jpg`, dan 4 PDF (`sertifikat AMDAL ok.pdf`, `Sertifkat Kompetensi_PPPA.pdf` — ada dobel di
  `Images/` dan `Images/Card/`).

### 1.6 Video
- 1 file: `Images/bg.mp4.mp4` — **18,3 MB**; 1 slide di hero `index.html:572-575`
  (`autoplay muted loop playsinline`, tanpa poster).

### 1.7 Audio
- 1 file: `Images/WhatsApp Audio 2025-12-08 at 20.32.09.mpeg` — **10,4 MB**.

### 1.8 Lain-lain
- `favicon.ico` (4 KB) dirujuk **hanya** oleh `index.html:8` (path absolut `/favicon.ico`); 7 halaman lain
  tidak punya `<link rel="icon">`.

---

## 2. Tombol ID/EN dan Letak Teks Inggris

### 2.1 Cara kerja (8 halaman, contoh `index.html:944-971`)
1. Tombol memanggil `setLanguage('id'|'en')`. Desktop: pil `ID`/`EN` (`index.html:465-466`);
   HP: `Indonesia`/`English` (`index.html:554-555`). Keempat tombol di-toggle kelas `.active`.
2. `setLanguage` mencari semua `[data-lang="kunci"]`, lalu menimpa `el.textContent` dengan teks `langData`.
3. Pilihan disimpan di `localStorage.setItem('lang', lang)`; saat `DOMContentLoaded` halaman memanggil
   `setLanguage(localStorage.getItem('lang') || 'id')`.
4. `<html lang="id">` **tidak pernah diubah** oleh JS; `<title>` juga tidak ikut berubah.

### 2.2 Letak teks Inggris
Di objek `const langData = { ... }` **di dalam `<script>` tiap halaman** (bukan file JSON/JS bersama).
Format `"kunci": { id: "...", en: "..." }`.

| Halaman | Baris mulai `langData` | Jumlah kunci |
|---|---|---|
| `index.html` | 896 | 39 |
| `tentang.html` | 649 | 34 |
| `Manajemen.html` | 578 | 29 |
| `tim_ahli.html` | 552 | 24 |
| `portofolio.html` | 714 | 61 |
| `layanan.html` | 565 | 36 |
| `blog.html` | 628 | 45 |
| `hubungi.html` | 566 | 27 |

Tidak ada kunci yang hilang (setiap `data-lang` di HTML punya pasangan) dan tidak ada kunci yang tidak terpakai.

### 2.3 Temuan bug: ikon SVG terhapus
Karena `el.textContent = ...` menghapus semua anak elemen, ikon `<svg>` di dalam elemen ber-`data-lang`
ikut terhapus setiap halaman dimuat. Terdampak di 8 halaman:
- tombol dropdown desktop `Manajemen` (`index.html:445-450`),
- 6 tautan menu HP (`data-lang="nav-home"`, `nav-about`, `nav-porto`, `nav-service`, `nav-blog`, `nav-contact`)
  yang masing-masing berisi `<svg class="w-5 h-5 mr-3">`.

Catatan: disimpulkan dari kode; belum diuji di browser.

### 2.4 Nilai `langData` tidak seragam antarhalaman
- `nav-about`: `Tentang Kami`/`About Us` (index, tentang, portofolio) vs `Tentang`/`About`
  (Manajemen, tim_ahli, layanan, blog, hubungi) — teks HTML-nya juga berbeda.
- `nav-blog`: `Blog&Artikel`/`Blog&Articles` (7 halaman) vs `Blog & Artikel`/`Blog & Articles` (portofolio).
- `serv-wtp` footer: `Instalasi WTP, STP, WWTP` vs `Instalasi WTP, STP,WWTP`.
- `nav-contact` EN: `Contact Us` (7 halaman) vs `Contact` (blog).

### 2.5 Teks yang belum punya versi Inggris
**(a) Tidak punya `data-lang` sama sekali**

| Halaman | Teks |
|---|---|
| Semua (8) | `ID`, `EN`, `Indonesia`, `English`, `office@octa818.com`, `Tel: 0815-188-4883`, `© 2025 PT. Octa Tirta Investment • All Rights Reserved` |
| `index.html` | `Muhammad Khaliq Mantiri`, `FOUNDER` (674), `Ir. Wisnu Salman`, `CO-FOUNDER` (686), `PPPA` (701), `AMDAL` (716), `×`, `Gambar 1`, `Gambar 2`, caption `Badan / Intelijen / Strategis` (758-760) |
| `Manajemen.html` | 5 nama orang (448, 458, 468, 478, 487) |
| `tim_ahli.html` | 3 nama orang (444, 453, 462) |
| `blog.html` | `Co-Founder` (502, 524), `Ir. Wisnu Salman` (504), `Andi Indah Sari` (526) |
| `portofolio.html` | sel tabel pembanding: `SWRO` (596), `BWRO` (597), `Sea Water Membranes` (605), `Brackish Water Membranes` (606), `> 99.7%`, `> 98%`, `Hingga 1.200 psi`, `Hingga 450 psi`, `Wajib (55–85 bar)`, `Diperlukan (10–20 bar)`, `Dual Media, UF, antiscalant & biocide`, `Multimedia, Cartridge Filter, antiscalant` (607-637) |
| `hubungi.html` | `YouTube` (417), `WhatsApp` (437), `Tel: 0815-188-4883` (438), `Email` (451), `office@octa818.com` (452) |

**(b) Ada kunci, tetapi EN identik dengan ID**
`nav-company`, `nav-tagline`, `serv-maint` (8 halaman); `company-name` (tentang);
`title-founder`, `role-founder`, `role-boc`, `role-cofounder`, `role-commissioner`, `role-director`,
`role-advisor` (Manajemen); `process-title`, `proc3`, `proc4`, `proc7` (portofolio); `serv3-title` (layanan).

**(c) Belum pasti**: apakah pemilik punya teks EN resmi untuk paragraf panjang (`prd.md` §9 no. 5).

---

## 3. Cara File Audio Dipakai

- Satu elemen `<audio>` tanpa `controls` di setiap halaman, tepat sebelum blok `<script>`:
  `index.html:869`, `tentang.html:629`, `Manajemen.html:560`, `tim_ahli.html:534`, `portofolio.html:696`,
  `layanan.html:547`, `blog.html:610`, `hubungi.html:548`.
  ```html
  <audio id="bg-music" src="Images/WhatsApp Audio 2025-12-08 at 20.32.09.mpeg" autoplay loop></audio>
  ```
- Skrip "Music Persist" (`index.html:1066-1087`, sama di 8 halaman): `volume = 0.5`; membaca
  `localStorage["octa_bg_music_time"]` dan `["octa_bg_music_paused"]`; melanjutkan dari posisi terakhir;
  kalau `play()` ditolak browser, menunggu klik pertama di halaman lalu memutar; tiap `timeupdate` menyimpan posisi.
- Fungsinya musik latar yang berlanjut antarhalaman, tanpa tombol matikan/volume.
- Ukuran **10,4 MB**, melebihi batas audio **10 MB** di `AGENTS.md` aturan 8.
- **Belum pasti** apakah isinya musik latar atau voice note (nama file = voice note WhatsApp, ekstensi `.mpeg`).

---

## 4. Struktur Menu (Desktop dan HP)

### 4.1 Desktop (≥ 1024px, `lg:flex`) — `index.html:438-467`, identik di 8 halaman
`Beranda` → `Tentang Kami` → **`Manajemen` (dropdown)** → `Portofolio` → `Layanan` → `Blog&Artikel`
→ `Hubungi Kami` → pil `ID` `EN`.

- Submenu satu tingkat: `Manajemen` → `Manajemen` (`Manajemen.html`), `Tim Ahli` (`tim_ahli.html`).
- Dropdown muncul **hanya saat hover** (`.group:hover .nav-dropdown`, `index.html:82-87`); tanpa handler klik,
  tanpa `aria-*`. Posisi `absolute top-full left-0 w-48`.
- Menu aktif: tiap halaman menandai satu item. Di `Manajemen.html:316` dan `tim_ahli.html:312` yang aktif adalah
  **tombol induk**, sub-tautannya tidak pernah aktif.

### 4.2 HP (< 1024px) — `index.html:470-557`
- Tombol hamburger `#btn-mobile` menukar ikon buka/tutup dan membuka `#menu-mobile` (transisi `max-height`).
- Tautan ber-ikon SVG: Beranda, Tentang Kami, Portofolio, Layanan, Blog & Artikel, Hubungi Kami.
- Submenu HP: `Manajemen` adalah `<button id="btn-mana-mobile">` yang membuka `#sub-mana-mobile`
  berisi 2 tautan: `Manajemen`, `Tim Ahli`; panah berputar 180°.
- Di bawahnya `Bahasa:` + tombol `Indonesia` | `English`.
- `menuMobile.style.maxHeight = "0px"` baru di-set oleh JS (`index.html:981`); semua `getElementById(...)` tanpa cek null.

### 4.3 Footer (menu kedua, semua halaman)
- 4 kolom: Logo + tagline · `Tautan Cepat` (Tentang Kami, Manajemen, Tim Ahli, Portofolio) · `Layanan`
  (**4 item teks biasa, bukan tautan**) · `Hubungi Kami` (alamat, email, `Tel: 0815-188-4883` → `wa.me`).
- Baris hak cipta `© 2025` di bawahnya.
- Pengecualian: `index.html:818` tautan footer `Portofolio` mengarah ke `#portofolio`; 7 halaman lain ke `portofolio.html`.

---

## 5. Gambar yang Dirujuk tetapi Tidak Ada / Beda Huruf

- **8 halaman utama: tidak ada yang hilang.** 43 rujukan `src`/`href`/`url()`/`openModal()` dicek
  case-sensitive — semuanya ada dengan ejaan persis.
- **Yang hilang** hanya di fragmen `blog` (tidak ditautkan): `Images/blog1.jpg` (`blog:6`),
  `Images/blog2.jpg` (`blog:15`), `Images/blog3.jpg` (`blog:24`) — ketiganya tidak ada di `Images/`.
- Nama file berisiko di server Linux: `Images/Ignatius .png` (ada **spasi sebelum `.png`**),
  `Images/mitra/octa mitra.jpeg`, `Images/mitra/kementrian pendidikan.png`, `Images/porto 3 mesin.jpeg`,
  `Images/porto 4 mesin.jpeg`, `Images/porto2 mesin.jpeg`, `Images/porto mesin.jpeg`, `Images/flow 1.jpeg`,
  `Images/flow 2.jpeg`, `Images/WASTE WATER TREATMENT PLANT.png`,
  `Images/WhatsApp Audio 2025-12-08 at 20.32.09.mpeg`, `Images/9.PNG` (ekstensi huruf besar),
  `Images/mitra/ESDM.svg` (SVG). Sejalan dengan temuan 10 di `prd.md`.

---

## 6. Perbedaan Legacy vs Docs

| # | Dokumen | Legacy (bukti) | Jenis |
|---|---|---|---|
| 1 | `database.md` §5: "Tulisan (1): 'Artikel & Pembahasan Holistik'"; `prd.md` §4: "1 artikel panjang statis" | `blog.html` memuat **2 artikel**: "Artikel & Pembahasan Holistik" (`blog.html:411, 418`) dan "Bahaya Timbal & Klorin dalam Air terhadap Kesehatan" (`blog.html:472-493`) | jumlah data |
| 2 | Tidak disebut di `prd.md` §4; tidak ada tabel/kolom di `database.md` §3 | `blog.html:497-540` bagian **CO-FOUNDERS**: 2 kartu orang (Ir. Wisnu Salman `Images/co-founder.jpeg`; Andi Indah Sari `Images/9.PNG`) + 8 paragraf (`cf1-p1..p5`, `cf2-p1..p3`) | data yatim |
| 3 | `database.md` §5: "Indah Sari Pananrangi (Commissioners; `9.PNG`)"; aturan "namanya mengikuti halaman Manajemen" | `blog.html:525-526`: **"Andi Indah Sari"**, jabatan **Co-Founder** (`blog.html:524`). Di `Manajemen.html:478`: "Indah Sari Pananrangi", badge "Commissioners" | nama + jabatan |
| 4 | `database.md` §5: Wisnu = `Advisor` (Manajemen) dan `Co-Founder` (Bersertifikat) | `Manajemen.html:488` → `Advisor`; `index.html:686` → `CO-FOUNDER`; `blog.html:502` → `Co-Founder` | jabatan |
| 5 | `design-brief.md` §3 "Manajemen: satu baris per tingkat"; `user-flow.md` §5 Tingkat 1/2/3 | `Manajemen.html:439` satu `grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3` berisi 5 kartu; **tidak ada baris/tingkat** di legacy. `database.md` §5: "Semua tingkat 1 dulu" | layout |
| 6 | `prd.md` §4 "Hero video, teks kecil, judul, deskripsi, 2 tombol"; `database.md` §4 blok `hero` = `tombol[]` | `index.html:566-576` hero = **slider 3 slide** (2 gambar `bg1.jpeg`, `bg2.jpg` + 1 video `bg.mp4.mp4`) berganti tiap 7 detik (`index.html:1006-1019`), tinggi 520/580px | layout + model data |
| 7 | `database.md` §3 `partners`: hanya `name` | `index.html:758-761` ada **teks 3 baris di samping logo BAIS** ("Badan / Intelijen / Strategis"); 11 mitra lain hanya alt | layout + model data |
| 8 | `prd.md` §4 & `scope.md` §1: halaman daftar artikel adalah halaman baru | Fragmen `blog` (root) sudah berisi grid 3 kartu contoh dengan gambar yang tidak ada, kelas `nav-i`/`mobile-nav-i`/`card-hover` tak terdefinisi, `data-lang` tanpa nilai, dan email `office@octatirta8.com` (`blog:44`). Tidak ditautkan | berkas sisa |
| 9 | `database.md` §3 `settings`: `favicon_path` | Hanya `index.html:8` memasang favicon; 7 halaman lain tidak | konsistensi |
| 10 | `prd.md` §6.6 SET-3: meta judul & deskripsi per halaman; `database.md` `pages.meta_description` | Tidak ada `<meta name="description">` di halaman mana pun; `<title>` beda format (`|` di index & tentang, `•` di 6 lainnya) | data belum ada |
| 11 | `database.md` `settings.email` (satu kunci) | Tautan email 9× memakai URL Gmail compose `https://mail.google.com/mail/?view=cm&fs=1&to=office@octa818.com`, bukan `mailto:` | layout/tautan |
| 12 | `AGENTS.md` aturan 8: audio maks 10 MB, video maks 20 MB | Audio = **10,4 MB** (melebihi); video = **18,3 MB** (hampir batas; default `upload_max_filesize` cPanel 2–8 MB) | batas unggah |
| 13 | `prd.md` §5 no. 6: footer 4 layanan, halaman Layanan 5 | **Cocok**: `index.html:825-828` 4 item; `layanan.html:401-478` 5 (termasuk Perizinan + 3 poin `izin1..3`) | cocok |
| 14 | `prd.md` §5 no. 5: "Commissioners" jamak | **Cocok**: `Manajemen.html:470, 479`; EN juga "Commissioners" | cocok |
| 15 | `prd.md` §5 no. 7: alt "Partner" | **Cocok**: `index.html:787` `image__4_-removebg-preview.png` alt `Partner` | cocok |
| 16 | `prd.md` §5 no. 1 & 2: WA `wa.me/6208151884883`; YouTube `https://youtube.com` | **Cocok**: WA muncul 9×; YouTube 1× (`hubungi.html:409`) | cocok |
| 17 | `prd.md` §5 no. 8: "© 2025" | **Cocok**: 8 halaman, teks identik | cocok |
| 18 | `database.md` §5 jumlah: partners 12, people 8, placements 10 (5/3/2), certificates 4, services 5, portfolios 1, posts 1, pages 8, categories 0 | Tercacah: mitra **12** (`index.html:758-794`), manajemen **5**, tim ahli **3**, bersertifikat **2**, sertifikat **4**, layanan **5**, portofolio **1**, halaman **8**, kategori **0** — semua cocok **kecuali posts (legacy 2, dok 1)** | jumlah data |
| 19 | `database.md` §5 daftar nama file mitra | Cocok seluruhnya (12 nama + file) | cocok |
| 20 | `AGENTS.md` aturan 1 & 3: "Pakai HTML, CSS, dan JS dari legacy/", "Jangan mengubah isi legacy/" | `legacy/` kosong; CSS/JS tidak berbentuk file (inline + Tailwind CDN). Instruksi "pakai file CSS/JS legacy" tidak bisa dijalankan apa adanya | proses |
| 21 | `scope.md` §6: "Teks EN lama ada di JavaScript" | **Benar**: 295 kunci `langData` di 8 blok `<script>` inline, banyak kunci berulang dengan nilai berbeda | cocok + catatan |

---

## 7. Pertanyaan Terbuka dan Saran

Jawaban pemilik dicatat di `docs/keputusan.md`. Saran audit:

| No | Pertanyaan | Saran audit |
|---|---|---|
| 1 | Nomor WhatsApp yang benar | `628151884883` (buang `0` setelah 62); ganti di 9 tempat |
| 2 | URL channel YouTube resmi | isi URL channel asli di `hubungi.html:409`; kalau belum ada, sembunyikan kartu YouTube |
| 3 | Jabatan resmi Ir. Wisnu Salman | `Advisor` (mengikuti halaman Manajemen); perbaiki 2 sebutan "Co-Founder" |
| 4 | Nama & jabatan resmi pemilik `Images/9.PNG` | `Indah Sari Pananrangi` + `Commissioner` (tunggal), satu orang satu nama |
| 5 | Nasib bagian CO-FOUNDERS `blog.html:497-540` | jadikan data orang + testimoni agar bisa diedit; jangan dibuang diam-diam |
| 6 | Artikel kedua ("Bahaya Timbal & Klorin") ikut dipindah | ya — jadikan 2 post, lalu perbarui `database.md` §5 dari "posts 1" ke "posts 2" |
| 7 | Fungsi file audio `.mpeg` (10,4 MB) | matikan dulu (`audio_enabled = false`), minta MP3 lebih kecil |
| 8 | Boleh autoplay audio dipertahankan | kalau ya, tambahkan tombol mute/play |
| 9 | Nama mitra `image__4_-removebg-preview.png` | minta namanya; sementara tanpa alt "Partner" |
| 10 | Teks 3 baris "Badan / Intelijen / Strategis" di pertahankan | tambahkan kolom `caption` opsional di `partners` |
| 11 | Hero: slider 3 slide atau 1 | pertahankan slider; tambah kolom slide di blok `hero`; kompres video ke < 8–10 MB |
| 12 | Struktur berjenjang Manajemen dipakai | simpan `level` di database, **tampilkan tetap 1 grid** seperti legacy agar desain publik tidak berubah |
| 13 | CSS/JS: pecah ke file aset atau inline | pindahkan ke satu file aset hasil salinan apa adanya; ganti Tailwind CDN dengan build |
| 14 | Bug ikon SVG terhapus oleh `setLanguage` | perbaiki (hanya menimpa text node) — perbaikan bug, bukan redesign |
| 15 | Teks tanpa EN diterjemahkan atau fallback | biarkan `en` kosong + fallback ke `id`; jangan mengarang terjemahan |
| 16 | Nama file berspasi & kapital dinormalkan | saat seeder, salin ke `public/uploads` dengan nama acak aman |
| 17 | Favicon di 7 halaman lain | pasang lewat layout Blade |
| 18 | Meta description per halaman | isi (SET-3 P2); boleh kosong dulu |
| 19 | Fragmen `blog` (tanpa ekstensi) | jangan dijadikan acuan (isinya fiktif); bangun daftar artikel sesuai `design-brief.md` §3 |

**Belum pasti (butuh konfirmasi pemilik):** isi rekaman audio; ada/tidak terjemahan EN resmi;
apakah `legacy/` akan diisi manual oleh pemilik.
