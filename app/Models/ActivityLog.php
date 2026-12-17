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

    public function moduleLabel(): string
    {
        return self::MODULE_LABELS[$this->subject_type]
            ?? class_basename((string) $this->subject_type);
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

        $changes = $this->changes ?? [];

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

        if ($model instanceof Page) {
            return $model->t('title') ?: $model->slug;
        }

        if ($model instanceof PageSection) {
            return $model->typeLabel();
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected static function judulDariArray(array $data): ?string
    {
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
        $changes = $this->changes ?? [];
        $lama = is_array($changes['old'] ?? null) ? $changes['old'] : [];
        $baru = is_array($changes['new'] ?? null) ? $changes['new'] : [];

        $kunci = array_values(array_unique(array_merge(array_keys($lama), array_keys($baru))));

        if ($kunci === []) {
            return '-';
        }

        $bagian = [];

        foreach ($kunci as $kolom) {
            $teksLama = static::formatNilai($lama[$kolom] ?? null);
            $teksBaru = static::formatNilai($baru[$kolom] ?? null);

            if ($teksLama === $teksBaru) {
                continue;
            }

            $bagian[] = $teksLama === ''
                ? Str::limit("{$kolom}: {$teksBaru}", 90)
                : ($teksBaru === ''
                    ? Str::limit("{$kolom}: {$teksLama}", 90)
                    : Str::limit("{$kolom}: {$teksLama} → {$teksBaru}", 90));
        }

        return $bagian === [] ? '-' : Str::limit(implode('; ', $bagian), 400);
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
                return trim((string) ($nilai['id'] ?? $nilai['en'] ?? ''));
            }

            return Str::limit((string) json_encode($nilai, JSON_UNESCAPED_UNICODE), 80);
        }

        return Str::limit((string) $nilai, 80);
    }
}
