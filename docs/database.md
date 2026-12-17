# Database: CMS Octa Tirta

Mesin: MySQL 8 / MariaDB 10.3+ · InnoDB · `utf8mb4_unicode_ci`

## 1. Konvensi
- Semua tabel punya `id` BIGINT UNSIGNED, `created_at`, `updated_at`, kecuali disebut lain.
- **Kolom dwibahasa** bertipe JSON: `{"id": "Teks Indonesia", "en": "English text"}`. Di model di-cast ke `array`. Jangan pakai kolom berakhiran `_id` untuk bahasa karena bentrok dengan konvensi foreign key.
- `sort_order` INT UNSIGNED, kecil tampil lebih dulu.
- `deleted_at` menandai soft delete (fitur Sampah).
- File disimpan sebagai path relatif di disk `uploads` (`public/uploads`).

## 2. Diagram Relasi
```mermaid
erDiagram
    PEOPLE ||--o{ PERSON_PLACEMENTS : "tampil di"
    PEOPLE ||--o{ CERTIFICATES : memiliki
    PAGES ||--o{ PAGE_SECTIONS : berisi
    PAGES ||--o{ MENU_ITEMS : ditautkan
    MENU_ITEMS ||--o{ MENU_ITEMS : submenu
    CATEGORIES ||--o{ POSTS : mengelompokkan
    USERS ||--o{ POSTS : membuat
    USERS ||--o{ ACTIVITY_LOGS : melakukan
    PORTFOLIOS ||--o{ PORTFOLIO_IMAGES : galeri
```
Tabel puncak tanpa foreign key ke tabel lain: `partners`, `services`, `settings`, `categories`, `pages`, `portfolios`.

## 3. Tabel

### users
| Kolom | Tipe | Keterangan |
|---|---|---|
| name | VARCHAR(100) | |
| email | VARCHAR(150) UNIQUE | |
| password | VARCHAR(255) | bcrypt/argon |
| role | ENUM('super_admin','editor') | default `editor` |
| is_active | BOOLEAN | default 1 |
| last_login_at | TIMESTAMP NULL | |
| remember_token | VARCHAR(100) NULL | |
| deleted_at | TIMESTAMP NULL | soft delete (Sampah) — tambahan Tahap 7B |

Peran: `super_admin` membuka semua menu; `editor` hanya konten (tanpa hapus permanen, tanpa menu Pengguna/Pengaturan/Menu/Teks Website/Log). Akun dengan `is_active = 0` atau terhapus (`deleted_at` terisi) tidak bisa masuk panel. Super Admin aktif terakhir dilindungi (tidak bisa dihapus, dinonaktifkan, atau diturunkan).

### partners (Mitra)
| Kolom | Tipe | Keterangan |
|---|---|---|
| name | VARCHAR(150) | juga dipakai sebagai alt logo |
| logo_path | VARCHAR(255) | |
| website_url | VARCHAR(255) NULL | |
| sort_order | INT | index |
| is_visible | BOOLEAN | default 1 |
| deleted_at | TIMESTAMP NULL | |

### people (Data Orang)
| Kolom | Tipe | Keterangan |
|---|---|---|
| name | VARCHAR(150) | |
| photo_path | VARCHAR(255) NULL | |
| photo_position | VARCHAR(20) | default `center`; `top` = foto tinggi, kepala tidak terpotong di lingkaran (`center`/`top`) — tambahan Tahap 4B |
| education | JSON NULL | dwibahasa |
| bio | JSON NULL | dwibahasa |
| deleted_at | TIMESTAMP NULL | |

### person_placements (posisi orang di website)
| Kolom | Tipe | Keterangan |
|---|---|---|
| person_id | FK people.id | ON DELETE RESTRICT |
| group | ENUM('management','expert','certified') | |
| position_title | JSON NULL | jabatan, dwibahasa |
| level | TINYINT UNSIGNED | default 1 (paling atas), 1 sampai 5 |
| sort_order | INT | urutan dalam tingkat |
| photo_override_path | VARCHAR(255) NULL | foto khusus untuk bagian ini |
| is_visible | BOOLEAN | default 1 |
| deleted_at | TIMESTAMP NULL | soft delete (Sampah) — tambahan Tahap 7B |

`UNIQUE(person_id, group)` · `INDEX(group, level, sort_order)` · soft delete hanya pada penempatan, tidak menghapus orangnya.

Query tampil: `WHERE group = ? AND is_visible = 1 ORDER BY level, sort_order`, dengan orang yang belum dihapus.

### certificates
| Kolom | Tipe | Keterangan |
|---|---|---|
| person_id | FK people.id NULL | ON DELETE SET NULL |
| title | JSON | |
| category | VARCHAR(50) | mis. PPPA, AMDAL |
| image_path | VARCHAR(255) | |
| sort_order | INT | |
| is_visible | BOOLEAN | |
| deleted_at | TIMESTAMP NULL | |

### categories
| Kolom | Tipe |
|---|---|
| slug | VARCHAR(120) UNIQUE |
| name | JSON |
| sort_order | INT |
| deleted_at | TIMESTAMP NULL |

Soft delete (Tahap 7B); saat kategori dihapus, `posts.category_id` tulisan terkait dikosongkan (tulisan tidak ikut terhapus).

### posts (Artikel & Blog)
| Kolom | Tipe | Keterangan |
|---|---|---|
| type | ENUM('artikel','blog') | |
| category_id | FK categories.id NULL | ON DELETE SET NULL |
| slug | VARCHAR(180) UNIQUE | otomatis dari judul ID |
| title | JSON | |
| excerpt | JSON NULL | |
| content | JSON | HTML per bahasa |
| cover_path | VARCHAR(255) NULL | |
| author_name | VARCHAR(150) NULL | |
| status | ENUM('draft','published') | default `draft` |
| published_at | DATETIME NULL | bisa di masa depan |
| meta_title, meta_description | JSON NULL | SEO |
| created_by, updated_by | FK users.id NULL | ON DELETE SET NULL |
| deleted_at | TIMESTAMP NULL | |

`INDEX(status, type, published_at)`. Tampil publik jika `status='published' AND published_at <= NOW()`, sehingga penjadwalan tidak butuh cron.

### services (Layanan)
| Kolom | Tipe | Keterangan |
|---|---|---|
| slug | VARCHAR(160) UNIQUE | |
| title, summary | JSON | |
| body | JSON NULL | |
| features | JSON NULL | array `[{"id": "...", "en": "..."}]` |
| image_path | VARCHAR(255) NULL | |
| sort_order | INT | |
| is_visible | BOOLEAN | |
| show_in_footer | BOOLEAN | |
| deleted_at | TIMESTAMP NULL | |

### portfolios
| Kolom | Tipe | Keterangan |
|---|---|---|
| slug | VARCHAR(160) UNIQUE | |
| title, category, summary | JSON | |
| blocks | JSON NULL | blok konten, lihat bagian 4 |
| client, location, capacity | VARCHAR(150) NULL | |
| year | SMALLINT NULL | |
| cover_path | VARCHAR(255) NULL | |
| status | ENUM('draft','published') | |
| is_featured | BOOLEAN | |
| sort_order | INT | |
| deleted_at | TIMESTAMP NULL | |

### portfolio_images
| Kolom | Tipe |
|---|---|
| portfolio_id | FK portfolios.id ON DELETE CASCADE |
| image_path | VARCHAR(255) |
| caption | JSON NULL |
| sort_order | INT |

### pages
| Kolom | Tipe | Keterangan |
|---|---|---|
| key | VARCHAR(50) UNIQUE NULL | `home`, `about`, `management`, `experts`, `portfolio`, `services`, `blog`, `contact`; NULL untuk halaman buatan admin |
| slug | VARCHAR(160) UNIQUE | |
| title | JSON | |
| meta_title, meta_description | JSON NULL | |
| is_published | BOOLEAN | |
| deleted_at | TIMESTAMP NULL | |

### page_sections
| Kolom | Tipe | Keterangan |
|---|---|---|
| page_id | FK pages.id | ON DELETE CASCADE |
| type | VARCHAR(50) | lihat bagian 4 |
| eyebrow, heading, body | JSON NULL | |
| data | JSON NULL | isian khusus per tipe (tombol, poin) |
| media_path | VARCHAR(255) NULL | gambar atau video |
| sort_order | INT | |
| is_visible | BOOLEAN | |
| deleted_at | TIMESTAMP NULL | |

### menu_items
| Kolom | Tipe | Keterangan |
|---|---|---|
| location | ENUM('header','footer') | |
| parent_id | FK menu_items.id NULL | ON DELETE CASCADE, maks 1 tingkat |
| label | JSON | |
| page_id | FK pages.id NULL | isi salah satu: page_id atau url |
| url | VARCHAR(255) NULL | |
| sort_order | INT | |
| is_visible | BOOLEAN | |
| deleted_at | TIMESTAMP NULL | soft delete (Sampah) — tambahan Tahap 7B, menghapus induk ikut menyembunyikan submenu |

### settings
| Kolom | Tipe |
|---|---|
| group | VARCHAR(50) |
| key | VARCHAR(100) UNIQUE |
| value | JSON NULL |

Kunci inti (13): `company_name`, `header_tagline`, `footer_tagline`, `logo_path`, `favicon_path`, `address`, `email`, `phone_display`, `whatsapp_number`, `youtube_url`, `audio_path`, `audio_enabled`, `copyright_text`.
Kunci label antarmuka (45, grup `teks`, awalan `teks_`): diatur lewat menu **Teks Website**, lihat `docs/teks-website.md` (termasuk grup `galat` untuk halaman 403/404 — Tahap 7B, total 58 baris `settings`).

Nilai awal dari website lama:

- `whatsapp_number` = `628151884883` (**diputuskan pemilik**, `docs/keputusan.md` K-01). Tautan dibentuk menjadi `https://wa.me/628151884883`. Nilai yang diketik admin dinormalkan dulu (buang `0` setelah `62`, buang spasi dan tanda hubung).
- `phone_display` = `0815-188-4883`.

### activity_logs
`user_id` FK users.id NULL (`NULL` = sistem), `action` VARCHAR(30) (`created`, `updated`, `deleted`, `restored`, `force_deleted`), `subject_type` VARCHAR(100) (kelas model), `subject_id` BIGINT, `changes` JSON NULL (`{"old": …, "new": …}`; **tanpa** `password`, `remember_token`, `token`, `last_login_at`), `created_at`.

Diisi otomatis oleh trait `App\Models\Concerns\LogsActivity` saat ada admin yang login; dibaca lewat menu **Log Aktivitas** `/admin/log` (hanya Super Admin, hanya baca) dan panel Dashboard. Menghapus model (soft delete) tetap meninggalkan log; hapus permanen/model tanpa SoftDeletes memakai event `forceDeleted`/`restored` lewat `registerModelEvent`.

Tabel bawaan Laravel: `password_reset_tokens`, `sessions`, `cache`.

## 4. Jenis Blok
| Tipe | Isi `data` | Dipakai di |
|---|---|---|
| `hero` | tombol[] (label, url, gaya) | Beranda |
| `rich_text` | | Beranda, Tentang |
| `text_image` | posisi gambar | Halaman baru |
| `certified_people` | | Beranda |
| `partners` | | Beranda |
| `people_list` | group | Manajemen, Tim Ahli |
| `service_list` | | Layanan |
| `portfolio_list` | | Portofolio |
| `post_list` | | Blog |
| `contact_cards` | kartu[] (ikon, judul, teks, tombol) | Hubungi Kami |

Blok proyek portofolio: `rich_text`, `bullet_list`, `process_steps`, `comparison_table` (judul kolom, grup baris, baris), `image`.

## 5. Data Awal (seeder dari website lama)
Teks panjang disalin dari folder `legacy/`, tidak ditulis ulang. `docs/keputusan.md` mengalahkan daftar di bawah.

**Aturan nama dan jabatan:** satu orang satu baris di `people`, namanya mengikuti halaman Manajemen. Jabatan tiap penempatan mengikuti halaman asalnya. Teks di dalam artikel lama tidak diubah.

**Jumlah yang diharapkan:** partners 12 · people 8 · person_placements 10 (5 manajemen, 3 ahli, 2 bersertifikat) · certificates 4 · services 5 · portfolios 1 · posts 2 (dua artikel dari `blog.html`; catatan lama menyebut 1) · pages 8 · categories 0.

**Settings:** semua kunci pada tabel `settings` diisi dari header, footer, dan halaman Hubungi Kami.

**Pages dan page_sections:** 8 halaman (`home`, `about`, `management`, `experts`, `portfolio`, `services`, `blog`, `contact`), dengan bagian sesuai urutan di HTML lama.

**Menu:** header dan submenu persis seperti HTML lama; footer "Tautan Cepat": Tentang Kami, Manajemen, Tim Ahli, Portofolio.

**Footer layanan:** `show_in_footer` = ya untuk 4 layanan yang sekarang tampil, tidak untuk Perizinan.

**Mitra (12):** BAIS (`BAIS.png`), Badan Industri Mineral (`BIM.png`), Octa Mining Niaga (`octa mitra.jpeg`), Kementerian Pendidikan Tinggi, Sains, dan Teknologi (`kementrian pendidikan.png`), Kementerian ESDM (`ESDM.svg`), Kementerian Lingkungan Hidup (`Kementrian.png`), Mitra AL (`al.png`), ITB (`itb.png`), IACPI (`iacpi-removebg-preview.png`), mitra tanpa nama (`image__4_-removebg-preview.png`), BCA (`bca.png`), Mandiri (`mandiri.png`). Cocokkan pasangan nama dan file dengan HTML lama.

**Manajemen:** Muhammad Khaliq Mantiri (Founder, Board of Director; `a1.png`), Ignatius Nicodemus (Co-Founder, Board of Commissioners; `Ignatius .png`), Putra Darma Purba (Co-Founder, Commissioners; `darma.jpeg`), Indah Sari Pananrangi (Commissioners; `9.PNG`), Ir. Wisnu Salman (Advisor; `wisnu.jpeg`). Semua tingkat 1 dulu; admin mengatur hierarkinya.

**Tim Ahli:** Jonathan Friedrich Saragi (`1.jpeg`), Farisa Adilla Iskandar (`2.jpeg`), Fitri Aulia Dini (`3.jpeg`); ketiganya Teknik Lingkungan ITB.

**Bersertifikat:** Muhammad Khaliq Mantiri (Founder), Ir. Wisnu Salman (Co-Founder), foto dari `Images/Card/`.

**Sertifikat:** 2 PPPA dan 2 AMDAL (`Images/Card/1.jpeg` sampai `4.jpeg`).

**Layanan (5):** Instalasi WTP, STP, WWTP; Sistem IPAL Industri; Maintenance & Service; Peralatan Reverse Osmosis; Perizinan.

**Portofolio (1):** Instalasi SWRO.

**Tulisan (1):** "Artikel & Pembahasan Holistik", tipe `artikel`.
