# Redesain Tampilan Dashboard Admin

Acuan visual: `docs/mockup-admin.html` (buka di browser; 4 menu bisa diklik: Dasbor, Artikel & Blog, Mitra, Manajemen). Mockup menunjukkan **arah tampilan**, bukan kode untuk ditempel. Terapkan lewat tema Filament.

## 1. Batasan
- Hanya tampilan dan kenyamanan pakai (UI/UX) di `/admin`.
- Jangan ubah database, model, logika, rute, hak akses, atau website publik.
- Semua fitur dan aksi yang ada tetap ada dan bisa dijangkau.
- Jangan menambah fitur atau filter baru. Jika mockup menampilkan tab yang filternya belum ada, lewati tab itu.

## 2. Masalah Tampilan Sekarang
1. Mode gelap dan hijau bawaan Filament tidak senada dengan website yang terang dan hijau sage.
2. Sidebar panjang; menu isi website yang sering dipakai tersembunyi di bawah.
3. Judul dobel (Manajemen ditulis tiga kali: breadcrumb, judul, kartu).
4. "Dasbor" di sidebar, "Dashboard" di judul.
5. Dasbor berisi empat kartu seragam dan tiga tombol kecil yang kurang membantu.
6. Log memakai istilah teknis ("Penempatan Orang").
7. Tombol "Hapus" merah berulang di setiap baris.
8. Lencana "Tingkat 1" diulang di semua baris.
9. Logo bertulisan hitam (ESDM) sulit dibaca di latar gelap.

## 3. Token Desain
| Token | Nilai | Pemakaian |
|---|---|---|
| forest | `#1E4B33` | Sidebar, tombol utama, judul |
| forest-hover | `#163A27` | Hover tombol utama |
| sage | `#7CA377` | Garis aksen, fokus, garis tombol sekunder |
| tint | `#F5F7F4` | Latar area konten |
| soft | `#E8EFE6` | Tab aktif, status Terbit |
| line | `#DFE6DD` | Garis pemisah dan tepi kartu |
| ink | `#1F2A24` | Teks utama |
| muted | `#66726B` | Teks sekunder |
| danger | `#B42318` | Hanya untuk tindakan menghapus |

- Teks berwarna sage di latar putih kurang kontras. Gunakan forest untuk teks.
- Huruf: **Poppins** 400, 500, 600. Judul halaman 26 px, judul kartu 15 px, isi 14 px, keterangan 12 px.
- Bentuk: tombol dan tab berbentuk pil (seperti website utama), kartu radius 14 px, gambar kecil radius 10 px.
- Kartu memakai garis tepi 1 px, tanpa bayangan tebal.
- **Mode terang saja.**

## 4. Kerangka
### Sidebar (248 px, latar forest)
- Logo putih + nama perusahaan.
- Item aktif: pil putih dengan teks forest (mengikuti tombol ID/EN di website).
- Urutan:
  - Dasbor
  - **Isi website:** Halaman, Artikel & Blog, Kategori, Layanan, Portofolio
  - **Perusahaan:** Mitra, Manajemen, Tim Ahli, Bersertifikat, Sertifikat, Data Orang
  - **Pengaturan:** Umum & Kontak, Menu, Teks Website, Pengguna, Log Aktivitas
- Di HP menjadi laci yang dibuka lewat tombol menu.

### Kepala halaman
Judul forest, garis aksen pendek gradasi sage ke forest di bawahnya, satu kalimat penjelasan ("tampil di mana"), dan **satu** tombol utama di kanan. Tanpa breadcrumb di halaman daftar.

## 5. Halaman

### Dasbor
1. Sapaan sesuai waktu + tanggal, tombol "Lihat website".
2. Tombol aksi cepat: Tulis artikel (utama), Tambah mitra, Tambah orang, Ubah kontak. Hanya tampil sesuai hak akses.
3. Satu kartu ringkasan berisi empat angka dipisah garis, bukan empat kartu.
4. Dua kolom: "Perubahan terbaru" sebagai kalimat (mis. "Mengubah data Farisa Adilla Iskandar") dan "Ubah isi website" berisi tautan.
5. Nama modul di log mengikuti nama menu (Manajemen, Tim Ahli), bukan "Penempatan Orang".

### Daftar (pola umum)
- Satu kartu: bilah atas berisi tab filter, kotak cari, tombol Urutkan.
- Tanpa judul dobel di dalam kartu.
- Baris lapang (tinggi sekitar 76 sampai 84 px), seluruh baris berubah warna saat disorot.
- Aksi: tombol "Ubah" terlihat; "Hapus", "Pulihkan", "Hapus permanen" masuk menu "⋯" dengan konfirmasi.
- Tombol Naik/Turun digabung dalam satu pil kecil. Tombol yang tidak bisa dipakai diredupkan. Beri tooltip.
- Tanggal berformat "17 Des 2026".

### Manajemen, Tim Ahli, Bersertifikat
- Foto bulat 52 px; nama tebal, jabatan di bawahnya (satu kolom).
- Tingkat menjadi judul kelompok ("Tingkat 1, baris paling atas · 5 orang"), bukan lencana per baris.
- Filter tingkat tampil sebagai tab. Aturan lama tetap: Urutkan aktif setelah tingkat dipilih; di tab "Semua" tombolnya nonaktif dengan tooltip.

### Mitra
- Logo di dalam kotak putih seragam 112 × 56 px, `object-fit: contain`.

### Artikel & Blog
- Sampul 100 × 58 px, judul ID tebal dengan judul EN kecil di bawahnya.
- Status sebagai pil berteks (Terbit/Draf), bukan hanya warna.

### Layanan, Portofolio, Halaman, Menu, lainnya
Ikuti pola daftar. Jangan tampilkan "-" untuk gambar kosong; pakai kotak soft berikon gambar.

### Form (tambah/ubah)
- Dikelompokkan dalam bagian berjudul; dua kolom di desktop (isi utama lebar, pengaturan di samping), satu kolom di HP.
- Tab **Indonesia | English** jelas terlihat.
- Area unggah menampilkan pratinjau dan ukuran yang disarankan.
- Tombol Simpan tetap terlihat di bawah layar saat form panjang.

### Login
Latar tint, kartu di tengah dengan bagian atas forest berisi logo putih, tombol pil forest.

### Keadaan kosong
Ikon sederhana, satu kalimat, satu tombol. Contoh: "Belum ada draf. Tulis artikel baru."

## 6. Yang Harus Dihindari
Gradasi besar sebagai latar, efek kaca/blur, emoji sebagai ikon, deretan kartu seragam, animasi hiasan, warna di luar token, teks serba huruf kapital, dan dekorasi yang tidak membantu pekerjaan.

## 7. Catatan Teknis
- Buat tema khusus Filament (`make:filament-theme`) dan daftarkan di panel.
- Utamakan konfigurasi panel (warna, font, mode terang, grup navigasi, breadcrumb) dan CSS pada class hook Filament. Publish view vendor hanya jika tidak ada jalan lain, dan jelaskan alasannya.
- Cek API terhadap versi Filament yang terpasang (Laravel Boost); jangan menebak.
- `npm run build` dijalankan di lokal. Folder `public/build` wajib ikut diunggah ke hosting.

## 8. Kriteria Selesai
- [ ] Tampilan senada dengan mockup di 1440 px dan 390 px, tanpa geser ke samping.
- [ ] Semua menu dan aksi lama masih berfungsi, termasuk untuk peran Editor.
- [ ] Fokus keyboard terlihat; kontras teks memenuhi WCAG AA.
- [ ] Semua tes lulus (SQLite, dan MariaDB jika `phpunit.mariadb.xml` ada).
- [ ] `npm run build` sukses, tanpa error di console.
- [ ] Website publik tidak berubah.
