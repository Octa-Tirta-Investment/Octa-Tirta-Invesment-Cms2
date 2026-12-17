<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use App\Support\PostContent;
use App\Support\Urls;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Post extends Model
{
    use HasFactory, HasTranslations, LogsActivity, SoftDeletes;

    public const TYPE_ARTIKEL = 'artikel';

    public const TYPE_BLOG = 'blog';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    /**
     * Label tipe tulisan.
     *
     * @var array<string, string>
     */
    public const TYPE_LABELS = [
        self::TYPE_ARTIKEL => 'Artikel',
        self::TYPE_BLOG => 'Blog',
    ];

    /**
     * Label status di admin.
     *
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draf',
        self::STATUS_PUBLISHED => 'Terbit',
    ];

    protected $fillable = [
        'type', 'category_id', 'slug', 'title', 'excerpt', 'content', 'cover_path',
        'author_name', 'status', 'published_at', 'meta_title', 'meta_description',
        'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'excerpt' => 'array',
            'content' => 'array',
            'meta_title' => 'array',
            'meta_description' => 'array',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Tulisan berstatus Terbit tanpa tanggal -> terbit sekarang.
        static::saving(function (Post $post): void {
            if ($post->status === self::STATUS_PUBLISHED && $post->published_at === null) {
                $post->published_at = now();
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Scope query
    |--------------------------------------------------------------------------
    */

    /**
     * Tulisan yang boleh tampil publik: status published dan published_at sudah lewat.
     * Tulisan terjadwal (published_at di masa depan) belum ikut.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Urut terbaru dulu (tanggal terbit, lalu id).
     */
    public function scopeLatestPublished(Builder $query): Builder
    {
        return $query->orderByDesc('published_at')->orderByDesc('id');
    }

    /**
     * Saring tipe: artikel / blog.
     */
    public function scopeOfType(Builder $query, ?string $type): Builder
    {
        return $query->when(
            filled($type) && isset(self::TYPE_LABELS[$type]),
            fn (Builder $q): Builder => $q->where('type', $type),
        );
    }

    /**
     * Saring kategori berdasarkan slug.
     */
    public function scopeInCategorySlug(Builder $query, ?string $slug): Builder
    {
        return $query->when(
            filled($slug),
            fn (Builder $q): Builder => $q->whereHas(
                'category',
                fn (Builder $c): Builder => $c->where('slug', $slug),
            ),
        );
    }

    /**
     * Pencarian sederhana di judul, ringkasan, dan isi (ID maupun EN).
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $pola = '%'.$term.'%';

        return $query->where(function (Builder $q) use ($pola): void {
            foreach (['title', 'excerpt', 'content'] as $kolom) {
                foreach (['id', 'en'] as $bahasa) {
                    $q->orWhere("{$kolom}->{$bahasa}", 'like', $pola);
                }
            }
        });
    }

    /**
     * Artikel terkait: kategori sama dulu, lalu tulisan terbit lain yang terbaru.
     *
     * @return Collection<int, Post>
     */
    public function related(int $limit = 3): Collection
    {
        $dasar = static::query()->published()->whereKeyNot($this->getKey());

        $satuKategori = $this->category_id
            ? (clone $dasar)->with('category')->where('category_id', $this->category_id)->latestPublished()->limit($limit)->get()
            : new Collection;

        if ($satuKategori->count() >= $limit) {
            return $satuKategori->values();
        }

        $lainnya = (clone $dasar)
            ->with('category')
            ->whereNotIn('id', $satuKategori->pluck('id'))
            ->latestPublished()
            ->limit($limit - $satuKategori->count())
            ->get();

        return $satuKategori->concat($lainnya)->values();
    }

    /*
    |--------------------------------------------------------------------------
    | Status dan label
    |--------------------------------------------------------------------------
    */

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    public function isScheduled(): bool
    {
        return $this->status === self::STATUS_PUBLISHED
            && $this->published_at !== null
            && $this->published_at->isFuture();
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * Kunci label tipe di menu Teks Website (blog.artikel / blog.blog).
     */
    public function typeTeksKey(): string
    {
        return $this->type === self::TYPE_BLOG ? 'blog.blog' : 'blog.artikel';
    }

    /**
     * Kunci label status di menu Teks Website (blog.draf / blog.terjadwal / blog.terbit).
     */
    public function statusTeksKey(): string
    {
        if ($this->isDraft()) {
            return 'blog.draf';
        }

        return $this->isScheduled() ? 'blog.terjadwal' : 'blog.terbit';
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? (string) $this->type;
    }

    /**
     * Label status yang dibaca admin: Draf, Terjadwal, atau Terbit.
     */
    public function statusLabel(): string
    {
        if ($this->isDraft()) {
            return 'Draf';
        }

        return $this->isScheduled() ? 'Terjadwal' : 'Terbit';
    }

    /**
     * Warna badge status untuk Filament.
     */
    public function statusColor(): string
    {
        if ($this->isDraft()) {
            return 'gray';
        }

        return $this->isScheduled() ? 'info' : 'success';
    }

    /**
     * Badge warna tipe: Artikel hijau tua, Blog hijau muda.
     */
    public function typeColor(): string
    {
        return $this->type === self::TYPE_BLOG ? 'success' : 'primary';
    }

    /*
    |--------------------------------------------------------------------------
    | Slug
    |--------------------------------------------------------------------------
    */

    /**
     * Slug unik dari judul: "judul-artikel", kalau sudah dipakai jadi
     * "judul-artikel-2", "-3", dan seterusnya. Data di Sampah ikut dihitung
     * supaya tautan lama tidak bertabrakan.
     */
    public static function uniqueSlug(string $judul, ?int $ignoreId = null): string
    {
        $dasar = Str::slug($judul) ?: 'tulisan';
        $slug = $dasar;
        $nomor = 2;

        while (static::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $q): Builder => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $dasar.'-'.$nomor++;
        }

        return $slug;
    }

    /*
    |--------------------------------------------------------------------------
    | Isi dan tampilan
    |--------------------------------------------------------------------------
    */

    /**
     * Isi tulisan yang sudah dibersihkan, siap ditampilkan di Blade.
     */
    public function contentHtml(?string $locale = null): string
    {
        return PostContent::render($this->t('content', $locale));
    }

    /**
     * Ringkasan: dari kolom ringkasan; kalau kosong, diambil dari awal isi
     * tanpa tag (dipotong rapi sampai batas kata).
     */
    public function excerptText(int $limit = 160, ?string $locale = null): string
    {
        $ringkasan = trim((string) ($this->t('excerpt', $locale) ?? ''));

        if ($ringkasan !== '') {
            return $ringkasan;
        }

        $teks = PostContent::plain($this->t('content', $locale));

        if (mb_strlen($teks) <= $limit) {
            return $teks;
        }

        // Potong di batas kata supaya tidak ada kata yang terbelah.
        $potong = mb_substr($teks, 0, $limit);
        $spasi = mb_strrpos($potong, ' ');

        if ($spasi !== false) {
            $potong = mb_substr($potong, 0, $spasi);
        }

        return rtrim($potong, ' ,.;:-').'…';
    }

    /**
     * Judul untuk <title> halaman detail (meta judul kalau diisi admin).
     */
    public function metaTitle(): string
    {
        return (string) ($this->t('meta_title') ?: $this->t('title'));
    }

    /**
     * Deskripsi untuk <meta name="description">.
     */
    public function metaDescription(): string
    {
        return (string) ($this->t('meta_description') ?: $this->excerptText(160));
    }

    public function coverUrl(): ?string
    {
        return Urls::media($this->cover_path);
    }

    /**
     * Tanggal terbit yang ditulis untuk pembaca, mis. "17 Desember 2026".
     */
    public function publishedDateLabel(): ?string
    {
        if (! $this->published_at) {
            return null;
        }

        return $this->published_at->copy()
            ->locale(app()->getLocale())
            ->translatedFormat('j F Y');
    }

    /**
     * Alamat halaman detail di website publik (mengikuti bahasa aktif).
     */
    public function url(?string $locale = null): string
    {
        return Urls::withLocale('/blog/'.$this->slug, $locale);
    }

    /**
     * Alamat pratinjau (hanya bisa dibuka admin yang login).
     */
    public function previewUrl(?string $locale = null): string
    {
        return Urls::withLocale('/blog/'.$this->slug.'/pratinjau', $locale);
    }
}
