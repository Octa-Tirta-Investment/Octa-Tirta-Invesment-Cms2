# Keputusan Pemilik

Sumber kebenaran paling kuat (lihat `AGENTS.md`). Jika bertentangan dengan `legacy/` atau `docs/` lain,
file ini yang menang.

Versi 1.0 · 17 Desember 2026 · Status: **sebagian — menunggu jawaban no. 2 sampai 7**

Aturan pengisian: setiap keputusan di bawah hanya dipakai kalau sudah terisi. Yang masih `[..]`
**belum diputuskan** dan tidak boleh diisi sendiri oleh pembangun (lihat `AGENTS.md` aturan 2:
jangan mengarang konten).

---

## 1. Temuan `prd.md` §5 dan pertanyaan audit

| No | Pertanyaan | Keputusan pemilik | Status | Dokumen yang terdampak |
|---|---|---|---|---|
| 1 | Nomor WhatsApp yang benar | **`628151884883`** | **DIPUTUSKAN** | `prd.md` §5 no. 1, `database.md` §3 `settings.whatsapp_number`, `user-flow.md` §8, `legacy/hubungi.html:430`, footer 8 halaman |
| 2 | URL channel YouTube | `[..]` | BELUM DIJAWAB | `prd.md` §5 no. 2, `database.md` `settings.youtube_url`, `legacy/hubungi.html:409` |
| 3 | Jabatan resmi Ir. Wisnu Salman | `[..]` | BELUM DIJAWAB | `prd.md` §5 no. 3, `database.md` §5 (Manajemen & Bersertifikat), `legacy/Manajemen.html:488`, `legacy/index.html:686`, `legacy/blog.html:502` |
| 4 | Nama dan jabatan resmi pemilik `Images/9.PNG` | `[..]` | BELUM DIJAWAB | `prd.md` §5 no. 4 & 5, `database.md` §5 (Manajemen), `legacy/Manajemen.html:478-479`, `legacy/blog.html:524-526` |
| 5 | Fungsi file audio (tetap putar / matikan) | `[..]` | BELUM DIJAWAB | `prd.md` §5 no. 9, `database.md` `settings.audio_path` & `audio_enabled`, `legacy` 8 halaman `<audio id="bg-music">` |
| 6 | Nama mitra yang belum bernama (`image__4_-removebg-preview.png`, alt "Partner") | `[..]` | BELUM DIJAWAB | `prd.md` §5 no. 7, `database.md` §5 daftar mitra, `legacy/index.html:787` |
| 7 | Jawaban pertanyaan audit lainnya | `[..]` | BELUM DIJAWAB | lihat `docs/audit-legacy.md` §7 (no. 6, 8–19) |

---

## 2. Keputusan yang sudah berlaku

### K-01 · Nomor WhatsApp = `628151884883` (diputuskan 17 Desember 2026)

- Nomor resmi perusahaan untuk semua tautan WhatsApp: **`628151884883`** (format internasional, tanpa `0`
  setelah `62`).
- Semua tautan `wa.me/6208151884883` di website lama salah dan harus memakai `628151884883`.
- Tampilan nomor untuk dibaca manusia tetap `0815-188-4883` (`settings.phone_display`).
- Di admin, nomor boleh diketik `0815…`, `0815-188-4883`, `+62 815 188 4883`, atau `62815…`; sistem
  menormalkannya menjadi `628151884883` sebelum disimpan (sesuai `user-flow.md` §8).
- Jumlah tautan yang harus diperbaiki di website lama: **9** — 8 footer halaman + 1 kartu WhatsApp di
  `legacy/hubungi.html:430`.
- Wajib diuji setelah dipasang: buka dari HP dan pastikan chat mengarah ke nomor perusahaan.

---

## 3. Yang belum diputuskan (jangan diisi sendiri)

Poin 2–7 di atas masih `[..]`. Selama belum dijawab, pembangun **tidak** mengubah:
- URL YouTube (biarkan seperti legacy, jangan dikarang),
- jabatan Wisnu Salman dan nama/jabatan pemilik `Images/9.PNG` (pakai teks legacy apa adanya, catat sebagai
  pertanyaan terbuka),
- status audio (jangan hapus file; siapkan saja sakelar `audio_enabled`),
- nama mitra `image__4_-removebg-preview.png` (pakai alt legacy "Partner" apa adanya).

Jika sebuah tahap terhalang oleh keputusan yang belum ada, **berhenti dan tanyakan** (lihat `AGENTS.md`
alur kerja), jangan menebak.
