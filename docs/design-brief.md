# Design Brief: Website dan Dashboard Admin Octa Tirta

## 1. Arah Desain
- **Website publik:** dipertahankan seperti sekarang. Yang berubah hanya sumber datanya.
- **Dashboard admin:** bersih, sederhana, mudah dipakai orang non-teknis, senada dengan warna perusahaan.

## 2. Identitas Visual
Nama: PT. OCTA TIRTA INVESTMENT · Tagline header: "Water Engineering Solutions" · Logo: versi putih (`Images/logo white.png`).

### Warna
Diambil dari screenshot Beranda. Cocokkan dengan nilai asli di CSS lama; CSS lama yang menang.

| Token | Hex | Pemakaian |
|---|---|---|
| `brand-sage` | `#7CA377` | Latar header |
| `brand-dark` | `#1E4B33` | Teks tombol putih, tombol utama admin |
| `brand-deep` | `#3B5C39` | Aksen dari nuansa foto |
| `surface` | `#FFFFFF` | Latar konten |
| `text` | `#1F2937` | Teks admin (usulan) |
| `muted` | `#6B7280` | Teks sekunder admin (usulan) |
| `danger` | `#B91C1C` | Hapus (usulan) |
| `warning` | `#B45309` | Draf (usulan) |

Catatan aksesibilitas: teks putih di atas `#7CA377` kontrasnya sekitar 2,9:1, di bawah standar WCAG AA (4,5:1). Di admin, gunakan `#1E4B33` untuk tombol berteks putih.

### Tipografi
Huruf website tampak seperti **Poppins** (verifikasi di CSS lama). Admin boleh memakai Poppins agar senada.
- Judul halaman admin: 24 px, semibold.
- Isi: 14 sampai 16 px.

## 3. Website Publik: Elemen yang Harus Dipertahankan
- Header hijau sage, logo kiri, menu kanan, garis bawah pada menu aktif, tombol ID/EN berbentuk pil.
- Hero video layar lebar, teks rata kiri: teks kecil kapital berjarak huruf, judul besar tebal putih, deskripsi.
- Dua tombol pil: isi putih ("Lihat Layanan") dan garis putih ("Hubungi Kami").
- Kartu orang, deretan logo mitra, lightbox sertifikat, footer 4 kolom.

### Halaman baru (mengikuti gaya yang sama)
- **Daftar Artikel & Blog:** judul halaman, tab Semua/Artikel/Blog, filter kategori, kotak cari, grid kartu (3 kolom desktop, 1 kolom HP), paginasi.
- **Detail artikel:** sampul, judul, tanggal, penulis, kategori, isi dengan lebar baca maks sekitar 720 px, artikel terkait.
- **Detail portofolio:** sampul, info proyek, blok konten, galeri.

### Jumlah data berubah-ubah
Tata letak harus tetap rapi berapa pun jumlahnya:
- Mitra: grid fleksibel, logo `object-fit: contain`, tinggi seragam.
- Manajemen: satu baris per tingkat, dipusatkan, turun ke bawah di layar kecil.
- Teks panjang tidak merusak kartu.

## 4. Dashboard Admin
Logo yang ada berwarna putih. Di panel admin, jangan tampilkan di latar putih: pakai nama teks atau latar `#1E4B33`.

### Tata letak
```
┌───────────────┬─────────────────────────────────────────────┐
│ Logo Octa     │  Judul halaman             [Lihat Website]  │
│               ├─────────────────────────────────────────────┤
│ Dashboard     │  [+ Tambah]     [Cari…]  [Filter] [Urutkan] │
│               │                                             │
│ KONTEN        │  ≡  Foto   Nama      Jabatan   Tk  Tampil ⋯ │
│  Artikel&Blog │  ≡  ( )    ……        ……        1    ●      │
│  Kategori     │  ≡  ( )    ……        ……        2    ●      │
│  Halaman      │                                             │
│  Layanan      │                                             │
│  Portofolio   │                                             │
│ PERUSAHAAN    │                                             │
│  Manajemen    │                                             │
│  Tim Ahli     │                                             │
│  Bersertifikat│                                             │
│  Sertifikat   │                                             │
│  Data Orang   │                                             │
│  Mitra        │                                             │
│ PENGATURAN    │                                             │
│  Menu         │                                             │
│  Umum&Kontak  │                                             │
│  Pengguna     │                                             │
│  Log          │                                             │
└───────────────┴─────────────────────────────────────────────┘
```

### Prinsip UX
1. Bahasa Indonesia di semua label, tombol, dan pesan.
2. Form dwibahasa memakai tab **Indonesia | English**.
3. Setiap unggahan punya pratinjau dan keterangan ukuran yang disarankan.
4. Urutan diubah lewat mode **Urutkan** (geser), ditambah tombol Naik/Turun.
5. Hapus selalu minta konfirmasi.
6. Notifikasi jelas setelah simpan, gagal, atau hapus.
7. Status memakai label berwarna dan teks: Terbit, Draf, Disembunyikan.
8. Sidebar menjadi menu hamburger di HP.

### Ukuran gambar yang disarankan
| Jenis | Ukuran | Rasio |
|---|---|---|
| Foto orang | 800 × 1000 px | 4:5 (disarankan; unggahan tidak dipaksa dipotong) |
| Logo mitra | lebar 400 px, PNG transparan | bebas |
| Sampul artikel | 1200 × 675 px | 16:9 |
| Sertifikat | sisi panjang 1600 px | asli |
| Video hero | 1920 × 1080, MP4, maks 20 MB | 16:9 |

### Keadaan yang perlu dirancang
Kosong ("Belum ada mitra. Tambahkan yang pertama."), memuat, gagal validasi, tidak punya akses (403), halaman tidak ditemukan (404).
