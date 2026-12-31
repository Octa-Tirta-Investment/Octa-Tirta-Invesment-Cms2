# Catatan: menyambungkan CMS ke website utama (31 Des 2026)

## Sebelumnya (masalah)
- `octatirtainvestment.com` = halaman statis GitHub Pages.
- Datanya diambil dari API lama `api.octatirtainvestment.com` (database terpisah).
- Panel admin CMS (Laravel + Filament) di Railway punya database sendiri.
- Akibatnya: menambah anggota di admin CMS tidak pernah mengubah website utama.

## Sesudahnya (perbaikan)
- Website utama sekarang membaca data langsung dari CMS:
  `https://octa-cms-production-fe2ac0ac.up.railway.app/api/public/{tabel}?lang=id|en`.
- `admin` di `octatirtainvestment.com/admin` dialihkan otomatis ke panel CMS
  (`https://octa-cms-production-fe2ac0ac.up.railway.app/admin`). Panel statis lama tidak dipakai lagi.
- Di panel CMS: setelah menyimpan "Data Orang" muncul tombol
  "Tempatkan di Manajemen / Tim Ahli / Bersertifikat" (orangnya langsung terpilih).

## Yang perlu diketahui pemilik
- Satu sumber data: database CMS di Railway. API lama (`api.octatirtainvestment.com`) tidak dipakai website lagi.
- Semua perubahan admin tampil di website setelah halaman dimuat ulang (tanpa cache).
- Alamat panel admin: https://octa-cms-production-fe2ac0ac.up.railway.app/admin

## Perbaikan lanjutan (keterangan mitra)
- Website utama sekarang menampilkan **Keterangan di samping logo** (kolom `caption` mitra):
  teks kecil di samping logo, baris baru (Enter) jadi baris baru, ikut bahasa ID/EN.
- Keterangan BAIS yang dulu ada di HTML lama dipulihkan ke database CMS
  ("Badan / Intelijen / Strategis").

## Perbaikan lanjutan (navbar halaman dalam)
- Jarak menu di halaman Tentang/Manajemen/Portofolio/Layanan/Blog/Hubungi sebelumnya 0 karena
  `.nav-link { padding: 6px 0 }` menimpa kelas `px-3`. Sekarang CSS memakai `padding-top/bottom`,
  jadi jarak kiri-kanan 12 px seperti beranda (semua 8 halaman HTML).
- Menu yang dibangun dari CMS (`website.js`) sekarang memakai ikon, panah, dan kelas aktif yang
  sama dengan markup beranda (desktop maupun menu HP), termasuk sub-menu Manajemen/Tim Ahli.

## Berkas yang diubah
- octa-cms: `app/Http/Controllers/PublicApiController.php`, `routes/public-api.php`,
  `bootstrap/app.php`, `routes/web.php`, `app/Filament/Resources/People/...`,
  `app/Filament/Resources/Placements/Pages/BaseCreatePlacement.php`, tes + `docs/progress.md`.
- Octatirtainvestment: `website.js` (alamat sumber data), `admin/index.html` (pengalihan).
