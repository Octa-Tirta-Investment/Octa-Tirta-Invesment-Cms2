# User Flow

## 1. Gambaran Umum
```mermaid
flowchart LR
    A[Admin] --> B["/admin"]
    B --> C{Login benar?}
    C -- Tidak --> B
    C -- Ya --> D[Dashboard]
    D --> E[Ubah konten] --> F[(Database)]
    F --> G[Website publik]
    H[Pengunjung] --> G
```

## 2. Login dan Lupa Password
```mermaid
flowchart TD
    A[Buka /admin] --> B[Isi email dan password]
    B --> C{Valid dan akun aktif?}
    C -- Ya --> D[Dashboard]
    C -- Tidak --> E[Pesan gagal]
    E --> F{Terlalu banyak percobaan?}
    F -- Ya --> G[Tunggu sebentar]
    F -- Tidak --> B
    G --> B
    B --> H[Lupa password] --> I[Email tautan reset] --> J[Password baru] --> B
```

## 3. Tambah Mitra dan Ubah Posisi
```mermaid
flowchart TD
    A[Menu Mitra] --> B{Mau apa?}
    B -- Tambah --> C[Klik Tambah] --> D[Isi nama, unggah logo, URL opsional] --> E{Valid?}
    E -- Tidak --> D
    E -- Ya --> F[Simpan, masuk urutan terakhir]
    B -- Ubah posisi --> G[Klik Urutkan] --> H[Geser baris] --> I[Urutan tersimpan]
    B -- Sembunyikan --> J[Matikan toggle Tampil]
    B -- Hapus --> K[Konfirmasi] --> L[Masuk Sampah]
    F --> M[Tampil di Beranda]
    I --> M
    J --> M
    L --> M
```

## 4. Ubah Manajemen (Foto, Nama, Jabatan)
```mermaid
flowchart TD
    A[Menu Manajemen] --> B{Tambah atau ubah?}
    B -- Tambah --> C[Pilih orang yang ada / buat orang baru]
    B -- Ubah --> D[Klik Edit]
    C --> E[Isi jabatan ID dan EN, pilih tingkat]
    D --> F[Ubah jabatan atau tingkat]
    D --> G[Ikon edit orang: ganti nama dan foto]
    E --> H[Simpan]
    F --> H
    G --> H
    H --> I[Halaman Manajemen berubah]
```

## 5. Atur Posisi Atas/Bawah
- **Tingkat** menentukan baris: Tingkat 1 di paling atas, Tingkat 2 di bawahnya, dan seterusnya.
- **Urutan** menentukan posisi di dalam baris yang sama.

```
Tingkat 1:            [ Founder / BOD ]
Tingkat 2:   [ Board of Commissioners ]  [ Commissioner ]  [ Commissioner ]
Tingkat 3:            [ Advisor ]
```
(Contoh susunan. Susunan resmi ditentukan admin.)

```mermaid
flowchart TD
    A[Menu Manajemen] --> B{Geser ke mana?}
    B -- Atas/bawah baris --> C[Tombol Naik tingkat / Turun tingkat]
    B -- Kiri/kanan --> D[Mode Urutkan, geser dalam tingkat yang sama]
    C --> E[Simpan otomatis]
    D --> E
    E --> F[Struktur publik berubah]
```

## 6. Tulis Artikel atau Blog
```mermaid
flowchart TD
    A[Menu Artikel & Blog] --> B[Tambah]
    B --> C[Pilih tipe: Artikel / Blog]
    C --> D[Judul, ringkasan, isi, sampul, kategori, penulis]
    D --> E{Status}
    E -- Draf --> F[Simpan] --> G[Pratinjau] --> D
    E -- Terbit sekarang --> H[Tampil di website]
    E -- Terbit nanti --> I[Isi tanggal] --> J[Tampil otomatis saat waktunya]
```

## 7. Ubah Isi Halaman (contoh: Hero Beranda)
```mermaid
flowchart TD
    A[Menu Halaman] --> B[Pilih Beranda] --> C[Pilih bagian Hero]
    C --> D[Ubah video, teks, tombol pada tab ID dan EN] --> E[Simpan] --> F[Lihat Website]
```

## 8. Ubah Kontak dan Pengaturan (Super Admin)
Pengaturan > Umum & Kontak > ubah alamat, email, telepon, WhatsApp, YouTube, logo, audio > Simpan. Header, footer, dan halaman Hubungi Kami ikut berubah.

Nomor WhatsApp boleh diketik `0815…`; sistem menyimpannya sebagai `62815…`.

## 9. Kelola Pengguna (Super Admin)
Pengguna > Tambah > nama, email, peran, password sementara > Simpan. Untuk mencabut akses: matikan **Aktif**.

## 10. Alur Pengunjung
```mermaid
flowchart TD
    A[Beranda] --> B[Layanan]
    A --> C[Tentang Kami] --> D[Manajemen / Tim Ahli]
    A --> E[Portofolio] --> F[Detail proyek]
    A --> G[Blog & Artikel] --> H[Filter / cari] --> I[Detail tulisan]
    A --> J[Hubungi Kami] --> K[WhatsApp / Email / YouTube]
    A --> L[Ganti bahasa ID/EN]
```
