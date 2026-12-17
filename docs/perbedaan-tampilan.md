# Perbandingan Tampilan: Website Lama vs Baru (Beranda)

Tahap 3 · halaman pertama yang dikerjakan: **Beranda** (`/` dan `/en`).
File gambar ada di `docs/screenshot/`.

## Cara pengambilan

- Playwright + Chromium headless, lebar **1920×1080** dan **390×844**, screenshot **halaman penuh**.
- Website lama: `http://127.0.0.1:8001/index.html` — saat Tahap 3 dilayani dari salinan sementara
  di root repo (`php -S`); sekarang salinan website lama sudah ada di `legacy/` dan bisa dilayani
  dengan `php -S 127.0.0.1:8001 -t legacy`.
- Website baru: `http://127.0.0.1:8000/` (ID) dan `http://127.0.0.1:8000/en` (EN), Laravel + SQLite berisi
  data seeder Tahap 2.
- Kedua halaman diperlakukan sama sebelum dipotret: interval slider hero dimatikan, halaman digulir sampai
  bawah lalu kembali ke atas, semua `.animate-on-scroll` dipaksa aktif (state akhir), gambar `loading="lazy"`
  dipaksa dimuat lebih dulu. Ini supaya yang dibandingkan adalah **tampilan akhir**, bukan tangkapan di tengah
  animasi.
- Hasil tangkapan browser: **0 error console** dan **0 permintaan 404/gagal** di semua 6 tangkapan
  (lama/baru-ID/baru-EN × 2 lebar).

## File

| Berkas | Isi |
|---|---|
| `beranda-lama-1920.png`, `beranda-lama-390.png` | website lama |
| `beranda-baru-id-1920.png`, `beranda-baru-id-390.png` | website baru, bahasa Indonesia |
| `beranda-baru-en-1920.png`, `beranda-baru-en-390.png` | website baru, bahasa Inggris |

## Hasil banding piksel (lama vs baru-ID)

Dibandingkan dengan PHP GD (toleransi beda warna 12/255).

| Lebar | Ukuran | Piksel beda | Persen | Letak beda |
|---|---|---|---|---|
| 1920 | 1920 × 2986 (sama persis) | 5.663 | 0,099% | baris y 26–46 (header), y 2243–2296 (mitra baris 1), y 2940–2948 (hak cipta) |
| 390 | 390 × 5673 (sama persis) | 4.103 | 0,185% | y 4006–4060 (mitra baris 1 kolom kiri), y 5628–5636 (hak cipta) |

Tinggi halaman, posisi tiap bagian, ukuran kartu, dan grid logo **identik** dengan website lama.
Ukuran tiap potongan juga diukur langsung dari DOM: hero 580 px, grid mitra 5 kolom × 201,6 px, kartu
100 px, tombol bahasa 28×34 px — sama di lama dan baru.

## Perbedaan yang tersisa

1. **Header — ikon panah pada tombol "Manajemen".** Di website lama, skrip terjemahan lama menimpa
   `textContent` tombol sehingga `<svg>` panahnya terhapus; di website baru panahnya tampil.
   Karena menu rata kanan, "Beranda" dan "Tentang Kami" bergeser 16 px ke kiri; item setelah "Manajemen"
   (Portofolio … Hubungi Kami, tombol ID/EN) posisinya sama.
   → **Perbaikan bug** yang tercatat di `docs/audit-legacy.md` §2.3, bukan perubahan desain.
2. **Logo mitra BAIS — teks "Badan / Intelijen / Strategis" di samping logo tidak ada** di website baru.
   Di legacy teks itu ditulis langsung di HTML; tabel `partners` belum punya kolom keterangan.
   → **Perlu keputusan pemilik** (pertanyaan audit no. 10: tambah kolom caption?). Selama belum diputuskan,
   logo BAIS tampil di tengah kartu tanpa keterangan.
3. **Tahun hak cipta** — lama `© 2025`, baru `© 2026` (tahun otomatis dari sistem).
4. **Menu HP (tidak terlihat di screenshot karena menu tertutup)** — di website lama ikon SVG tiap tautan
   menu HP ikut terhapus oleh skrip terjemahan; di website baru ikonnya tampil. → perbaikan bug yang sama.
5. **Teks di dalam halaman:** tidak ada perbedaan teks ID pada Beranda. Versi EN sekarang memakai teks dari
   database (dulu dari objek `langData` di dalam JS).

## Tidak bisa saya pastikan (butuh mata/percobaan pemilik)

- **Suara audio latar** tidak bisa saya dengar; yang terverifikasi hanya file-nya dimuat (HTTP 200) dan
  elemen `<audio autoplay loop>` ada di kedua versi.
- **Rasa animasi** (reveal saat digulir, transisi hover, kecepatan slider 7 detik, lightbox sertifikat)
  tidak bisa saya nilai dari gambar diam; logikanya disalin apa adanya dari legacy.
- **Tampilan slide 2, 3, dan slide video hero** tidak ada di screenshot (slider dimatikan pada slide 1).
- **Tampilan dropdown "Manajemen" saat hover** dan **menu HP saat dibuka** tidak terpotret.
- Perbandingan dilakukan di mesin yang sama dengan font Google Fonts dari internet; kalau pengunjung
  tidak bisa memuat Google Fonts/Tailwind CDN, tampilan bisa berbeda (masalah yang sama ada di website lama).
- Semua kesimpulan visual di atas berdasarkan **banding piksel** dan pengukuran DOM, bukan penilaian
  estetika saya; saya tidak bisa melihat gambar secara langsung.

---

# Tentang Kami (Tahap 6B)

Perbandingan halaman **Tentang Kami** baru (`http://127.0.0.1:8000/tentang-kami`, data dari 6 blok teks
database) dengan `tentang.html` lama (`http://127.0.0.1:8001/tentang.html`), cara potret sama dengan Beranda
(gambar `loading="lazy"` dipaksa dimuat, animasi akhir dipaksa aktif, tanpa error console/404).

| Lebar | Ukuran | Piksel beda | Persen | Letak beda |
|---|---|---|---|---|
| 1920 | 1920 × 1749 (sama persis) | 1.734 | 0,052% | y 26–46 (header), y 1703–1711 (baris hak cipta/footer) |
| 390 | 390 × 2964 (sama persis) | 1.794 | 0,155% | y 1797–1836 (footer), y 2919–2927 (baris hak cipta) |

Tinggi halaman, posisi tiap bagian, kartu, ikon, dan teks **identik** dengan website lama. Sisa beda hanya
perbedaan kecil yang sudah dikenal dari tahap sebelumnya (ikon panah menu di header, ejaan layanan footer,
tahun hak cipta 2026).

File: `docs/screenshot/tentang-kami-{lama,baru}-{1920,390}.png`.

---

# Layanan (Tahap 6C)

Perbandingan halaman **Layanan** baru (`http://127.0.0.1:8000/layanan`, data dari 5 layanan di database)
dengan `layanan.html` lama (`http://127.0.0.1:8001/layanan.html`), cara potret sama dengan tahap sebelumnya
(gambar `loading="lazy"` dipaksa dimuat, animasi akhir dipaksa aktif, tanpa error console/404).

| Lebar | Ukuran | Piksel beda | Persen | Letak beda |
|---|---|---|---|---|
| 1920 | 1920 × 1414 (sama persis) | 2.371 | 0,087% | y 26–39 (header), y 1172–1183 (footer), y 1368–1376 (hak cipta) |
| 390 | 390 × 2650 (sama persis) | 755 | 0,073% | y 2072–2083 (footer), y 2253–2262 (footer), y 2604–2612 (hak cipta) |

Tinggi halaman, grid kartu, ikon SVG 5 layanan lama, kartu Perizinan selebar dua kolom dengan 3 poin
bernomor, dan teks **identik** dengan website lama. Sisa beda hanya perbedaan kecil yang sudah dikenal dari
tahap sebelumnya (ikon panah menu di header, ejaan layanan footer, tahun hak cipta 2026).

File: `docs/screenshot/layanan-{lama,baru}-{1920,390}.png`.

# Portofolio (Tahap 6C)

Perbandingan halaman **Portofolio** baru (`http://127.0.0.1:8000/portofolio`, data proyek SWRO dari database
dengan blok dan galeri yang sama dengan halaman lama) dengan `portofolio.html` lama
(`http://127.0.0.1:8001/portofolio.html`), cara potret sama.

| Lebar | Ukuran | Piksel beda | Persen | Letak beda |
|---|---|---|---|---|
| 1920 | 1920 × 4365 (sama persis) | 2.818 | 0,034% | y 26–46 (header), y 4319–4327 (baris hak cipta) |
| 390 | 390 × 5684 (sama persis) | 147 | 0,007% | y 5639–5647 (baris hak cipta) |

Tinggi halaman, urutan blok (Prinsip Kerja, Keuntungan, kartu gambar + 9 langkah proses, galeri 4 gambar,
gambar WWTP, tabel perbandingan SWRO vs BWRO), ukuran kartu, tabel, dan teks **identik** dengan website lama.
Sisa beda hanya area header dan baris hak cipta yang sudah dikenal.

Perbedaan yang disengaja: **judul proyek di halaman `/portofolio` kini berupa tautan ke halaman detail**
(`/portofolio/{slug}`) tanpa mengubah tata letak. Halaman detail adalah halaman baru (tidak ada padanannya di
website lama); foto dan isinya diambil dari data proyek yang sama. Versi bahasa Inggris memakai teks EN dari
database (dulu dari objek `langData` di JS).

File: `docs/screenshot/portofolio-{lama,baru}-{1920,390}.png`, `docs/screenshot/portofolio-detail-{1440,390}.png`.

---

# Halaman 403 & 404 (Tahap 7B)

Halaman **403** (akses ditolak) dan **404** (tidak ditemukan) adalah halaman baru yang tidak ada padanannya
di website lama. Keduanya memakai layout publik yang sama dengan halaman lain (header, menu, footer, audio)
dengan isi singkat di tengah: kode angka, judul, penjelasan, dan tombol **Kembali ke Beranda**. Teksnya bisa
diubah di menu **Teks Website** grup **Halaman galat**; halaman diberi `robots: noindex, nofollow`.

Screenshot: `docs/screenshot/admin-403-7b-1440.png` (403 saat Editor membuka halaman khusus Super Admin) dan
`docs/screenshot/halaman-404-7b-1440.png` (404 publik).
