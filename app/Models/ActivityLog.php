<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * Label aksi untuk tampilan admin.
     *
     * @var array<string, string>
     */
    public const ACTION_LABELS = [
        'created' => 'Dibuat',
        'updated' => 'Diubah',
        'deleted' => 'Dihapus (Sampah)',
        'restored' => 'Dipulihkan',
        'force_deleted' => 'Dihapus permanen',
    ];

    /**
     * Label modul untuk tampilan admin.
     *
     * @var array<string, string>
     */
    public const MODULE_LABELS = [
        User::class => 'Pengguna',
        Setting::class => 'Pengaturan',
        Partner::class => 'Mitra',
        Person::class => 'Data Orang',
        PersonPlacement::class => 'Penempatan Orang',
        Certificate::class => 'Sertifikat',
        Category::class => 'Kategori',
        Post::class => 'Artikel & Blog',
        Service::class => 'Layanan',
        Portfolio::class => 'Portofolio',
        PortfolioImage::class => 'Galeri Portofolio',
        Page::class => 'Halaman',
        PageSection::class => 'Bagian Halaman',
        MenuItem::class => 'Menu',
    ];

    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'changes'];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function actionLabel(): string
    {
        return self::ACTION_LABELS[$this->action] ?? (string) $this->action;
    }

    public function actionColor(): string
    {
        return match ($this->action) {
            'created', 'restored' => 'success',
            'deleted' => 'warning',
            'force_deleted' => 'danger',
            default => 'gray',
        };
    }

    /**
     * Data perubahan (snapshot lama/baru) dalam bentuk array.
     *
     * Harus lewat getAttribute(): Eloquent punya properti internal protected
     * $changes sendiri, jadi `$this->changes` di dalam model ini menunjuk
     * properti itu (selalu kosong), bukan kolom JSON-nya.
     *
     * @return array<string, mixed>
     */
    protected function dataPerubahan(): array
    {
        $changes = $this->getAttribute('changes');

        return is_array($changes) ? $changes : [];
    }

    /**
     * Nama modul untuk tampilan admin. Mengikuti nama menu di admin:
     * person placement memakai nama grupnya (Manajemen/Tim Ahli/Bersertifikat),
     * bagian halaman masuk ke Halaman, galeri ke Portofolio.
     */
    public function moduleLabel(): string
    {
        if ($this->subject_type === PersonPlacement::class) {
            $changes = $this->dataPerubahan();
            $group = $changes['new']['group'] ?? $changes['old']['group'] ?? null;

            if (! is_string($group) || $group === '') {
                $group = PersonPlacement::withTrashed()->whereKey($this->subject_id)->value('group');
            }

            return PersonPlacement::GROUP_LABELS[$group] ?? 'Data Orang';
        }

        return match ($this->subject_type) {
            PageSection::class => 'Halaman',
            PortfolioImage::class => 'Portofolio',
            default => self::MODULE_LABELS[$this->subject_type]
                ?? class_basename((string) $this->subject_type),
        };
    }

    /**
     * Judul/nama objek yang diubah, dibaca dari data saat ini atau snapshot log.
     */
    public function subjectTitle(): string
    {
        $model = $this->subjekSaatIni();

        if ($model) {
            $judul = static::judulDariModel($model);

            if (filled($judul)) {
                return $judul;
            }
        }

        $changes = $this->dataPerubahan();

        foreach (['new', 'old'] as $bagian) {
            $judul = static::judulDariArray($changes[$bagian] ?? []);

            if (filled($judul)) {
                return $judul;
            }
        }

        return '#'.$this->subject_id;
    }

    protected function subjekSaatIni(): ?Model
    {
        $kelas = $this->subject_type;

        if (! is_string($kelas) || ! class_exists($kelas) || ! is_subclass_of($kelas, Model::class)) {
            return null;
        }

        $query = $kelas::query();

        if (method_exists($kelas, 'bootSoftDeletes') || in_array(SoftDeletes::class, class_uses_recursive($kelas), true)) {
            $query = $kelas::withTrashed();
        }

        return $query->find($this->subject_id);
    }

    protected static function judulDariModel(Model $model): ?string
    {
        if ($model instanceof Setting) {
            return $model->key;
        }

        if ($model instanceof Page) {
            return $model->t('title') ?: $model->slug;
        }

        if ($model instanceof PageSection) {
            $judul = $model->t('heading');

            return filled($judul) ? (string) $judul : $model->typeLabel();
        }

        if ($model instanceof PersonPlacement) {
            $nama = $model->person()->withTrashed()->value('name');

            return filled($nama) ? (string) $nama : ($model->t('position_title') ?: null);
        }

        foreach (['title', 'name', 'label', 'position_title', 'heading'] as $kolom) {
            if (! array_key_exists($kolom, $model->getAttributes())) {
                continue;
            }

            if (method_exists($model, 't')) {
                $nilai = $model->t($kolom);

                if (filled($nilai)) {
                    return (string) $nilai;
                }
            }

            $nilai = $model->getAttribute($kolom);

            if (is_array($nilai)) {
                $nilai = $nilai['id'] ?? $nilai['en'] ?? null;
            }

            if (filled($nilai)) {
                return (string) $nilai;
            }
        }

        if ($model instanceof Category) {
            return $model->t('name') ?: $model->slug;
        }

        if ($model instanceof PortfolioImage) {
            return $model->t('caption') ?: basename((string) $model->image_path);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected static function judulDariArray(array $data): ?string
    {
        // Snapshot penempatan orang: pakai nama orangnya bila datanya masih ada.
        if (filled($data['person_id'] ?? null)) {
            $nama = Person::withTrashed()->whereKey($data['person_id'])->value('name');

            if (filled($nama)) {
                return (string) $nama;
            }
        }

        foreach (['name', 'title', 'label', 'key', 'position_title', 'heading', 'caption'] as $kolom) {
            $nilai = $data[$kolom] ?? null;

            if (is_array($nilai)) {
                $nilai = $nilai['id'] ?? $nilai['en'] ?? null;
            }

            if (filled($nilai)) {
                return (string) $nilai;
            }
        }

        $keterangan = $data['keterangan'] ?? null;

        return filled($keterangan) ? (string) $keterangan : null;
    }

    /**
     * Ringkasan perubahan untuk tabel log: "judul: Lama → Baru".
     */
    public function changesSummary(): string
    {
        $changes = $this->dataPerubahan();
        $lama = is_array($changes['old'] ?? null) ? $changes['old'] : [];
        $baru = is_array($changes['new'] ?? null) ? $changes['new'] : [];

        $kunci = array_values(array_unique(array_merge(array_keys($lama), array_keys($baru))));

        if ($kunci === []) {
            return '-';
        }

        // Kolom penting (judul/nama/status) ditampilkan lebih dulu.
        usort($kunci, static function (string $a, string $b): int {
            $posisi = static function (string $kolom): int {
                $i = array_search($kolom, self::FIELD_ORDER, true);

                return $i === false ? PHP_INT_MAX : (int) $i;
            };

            return $posisi($a) <=> $posisi($b);
        });

        $bagian = [];

        foreach ($kunci as $kolom) {
            if (static::kolomDiabaikan((string) $kolom)) {
                continue;
            }

            $teksLama = static::formatNilai($lama[$kolom] ?? null);
            $teksBaru = static::formatNilai($baru[$kolom] ?? null);

            if ($teksLama === $teksBaru) {
                continue;
            }

            $label = static::labelKolom((string) $kolom);

            // Kolom berkas (logo, foto, gambar): cukup tulis "diisi/diganti/dihapus",
            // bukan nama berkas acak yang panjang.
            if (str_ends_with((string) $kolom, '_path')) {
                $bagian[] = match (true) {
                    $teksBaru === '' => "{$label}: dihapus",
                    $teksLama === '' => "{$label}: diisi",
                    default => "{$label}: diganti",
                };

                continue;
            }

            $bagian[] = $teksLama === ''
                ? "{$label}: {$teksBaru}"
                : ($teksBaru === ''
                    ? "{$label}: {$teksLama}"
                    : "{$label}: {$teksLama} → {$teksBaru}");
        }

        if ($bagian === []) {
            return $this->action === 'created' ? 'Data baru' : '-';
        }

        $tampil = array_slice($bagian, 0, 3);
        $sisa = count($bagian) - count($tampil);

        return Str::limit(implode('; ', $tampil).($sisa > 0 ? " (+{$sisa} lainnya)" : ''), 160);
    }

    /**
     * Urutan kolom yang ditampilkan lebih dulu di ringkasan perubahan.
     *
     * @var array<int, string>
     */
    public const FIELD_ORDER = [
        'title', 'name', 'label', 'heading', 'position_title',
        'is_published', 'status', 'is_visible', 'is_active', 'slug',
    ];

    /**
     * Label kolom yang enak dibaca di tabel log.
     *
     * @var array<string, string>
     */
    public const FIELD_LABELS = [
        'title' => 'Judul',
        'name' => 'Nama',
        'slug' => 'Slug',
        'label' => 'Label',
        'heading' => 'Judul',
        'eyebrow' => 'Teks kecil',
        'body' => 'Isi',
        'summary' => 'Ringkasan',
        'description' => 'Deskripsi',
        'content' => 'Isi tulisan',
        'url' => 'Tautan',
        'link' => 'Tautan',
        'image_path' => 'Gambar',
        'logo_path' => 'Logo',
        'photo_path' => 'Foto',
        'photo_position' => 'Posisi foto',
        'photo_override_path' => 'Foto khusus',
        'cover_path' => 'Gambar sampul',
        'media_path' => 'Gambar',
        'favicon_path' => 'Favicon',
        'audio_path' => 'Audio',
        'is_published' => 'Terbit',
        'is_visible' => 'Tampil',
        'is_active' => 'Aktif',
        'show_in_footer' => 'Tampil di footer',
        'featured' => 'Unggulan',
        'position' => 'Posisi',
        'position_title' => 'Jabatan',
        'education' => 'Pendidikan',
        'bio' => 'Bio',
        'level' => 'Tingkat',
        'group' => 'Bagian',
        'sort_order' => 'Urutan',
        'location' => 'Lokasi',
        'role' => 'Peran',
        'email' => 'Email',
        'type' => 'Jenis',
        'category' => 'Kategori',
        'status' => 'Status',
        'published_at' => 'Tanggal terbit',
        'meta_title' => 'Meta title',
        'meta_description' => 'Meta description',
        'keterangan' => 'Keterangan',
    ];

    protected static function labelKolom(string $kolom): string
    {
        return self::FIELD_LABELS[$kolom] ?? str_replace('_', ' ', $kolom);
    }

    /**
     * Kolom teknis yang tidak perlu ditampilkan di ringkasan perubahan.
     */
    protected static function kolomDiabaikan(string $kolom): bool
    {
        return in_array(ltrim($kolom, '_'), [
            'id', 'user_id', 'person_id', 'page_id', 'parent_id', 'subject_id',
            'sections_count', 'placements_count', 'created_at', 'updated_at',
            'deleted_at', 'last_login_at', 'remember_token',
        ], true);
    }

    protected static function formatNilai(mixed $nilai): string
    {
        if ($nilai === null) {
            return '';
        }

        if (is_bool($nilai)) {
            return $nilai ? 'Ya' : 'Tidak';
        }

        if (is_array($nilai)) {
            if (array_key_exists('id', $nilai) || array_key_exists('en', $nilai)) {
                return Str::limit(trim((string) ($nilai['id'] ?? $nilai['en'] ?? '')), 45);
            }

            return Str::limit(count($nilai).' item', 45);
        }

        return Str::limit((string) $nilai, 45);
    }
}
