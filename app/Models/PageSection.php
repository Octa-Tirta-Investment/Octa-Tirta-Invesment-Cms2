<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PageSection extends Model
{
    use HasFactory, HasTranslations, LogsActivity, SoftDeletes;

    public const TYPE_HERO = 'hero';

    public const TYPE_RICH_TEXT = 'rich_text';

    public const TYPE_TEXT_IMAGE = 'text_image';

    public const TYPE_CERTIFIED_PEOPLE = 'certified_people';

    public const TYPE_PARTNERS = 'partners';

    public const TYPE_PEOPLE_LIST = 'people_list';

    public const TYPE_SERVICE_LIST = 'service_list';

    public const TYPE_PORTFOLIO_LIST = 'portfolio_list';

    public const TYPE_POST_LIST = 'post_list';

    public const TYPE_FOUNDER_CARDS = 'founder_cards';

    public const TYPE_CONTACT_CARDS = 'contact_cards';

    /**
     * Label jenis blok di admin.
     *
     * @var array<string, string>
     */
    public const TYPE_LABELS = [
        self::TYPE_HERO => 'Hero (banner beranda)',
        self::TYPE_RICH_TEXT => 'Teks',
        self::TYPE_TEXT_IMAGE => 'Teks + gambar',
        self::TYPE_CERTIFIED_PEOPLE => 'Orang bersertifikat & sertifikat',
        self::TYPE_PARTNERS => 'Mitra kami',
        self::TYPE_PEOPLE_LIST => 'Daftar orang (Manajemen / Tim Ahli)',
        self::TYPE_SERVICE_LIST => 'Daftar layanan',
        self::TYPE_PORTFOLIO_LIST => 'Daftar portofolio',
        self::TYPE_POST_LIST => 'Daftar artikel & blog',
        self::TYPE_FOUNDER_CARDS => 'Kartu co-founder',
        self::TYPE_CONTACT_CARDS => 'Kartu kontak',
    ];

    /**
     * Jenis blok yang boleh dipakai halaman buatan admin (tanpa "key").
     *
     * @var array<int, string>
     */
    public const ALLOWED_CUSTOM = [
        self::TYPE_RICH_TEXT,
        self::TYPE_TEXT_IMAGE,
    ];

    /**
     * Jenis blok yang boleh dipakai tiap halaman bawaan, mengikuti templatnya.
     *
     * @var array<string, array<int, string>>
     */
    public const ALLOWED_BY_PAGE = [
        'home' => [
            self::TYPE_HERO,
            self::TYPE_RICH_TEXT,
            self::TYPE_CERTIFIED_PEOPLE,
            self::TYPE_PARTNERS,
        ],
        'about' => [
            self::TYPE_RICH_TEXT,
        ],
        'management' => [
            self::TYPE_PEOPLE_LIST,
        ],
        'experts' => [
            self::TYPE_PEOPLE_LIST,
        ],
        'portfolio' => [
            self::TYPE_PORTFOLIO_LIST,
        ],
        'services' => [
            self::TYPE_SERVICE_LIST,
        ],
        'blog' => [
            self::TYPE_POST_LIST,
            self::TYPE_FOUNDER_CARDS,
        ],
        'contact' => [
            self::TYPE_CONTACT_CARDS,
        ],
    ];

    /**
     * Jenis blok yang hanya boleh muncul satu kali di halaman tertentu.
     *
     * Template halaman bawaan hanya menampilkan satu blok untuk jenis ini.
     * Tanpa batasan ini admin bisa membuat blok kedua yang tidak pernah tampil
     * di website (firstWhere selalu mengambil blok pertama).
     *
     * @var array<string, array<int, string>>
     */
    public const SINGLETON_BY_PAGE = [
        'home' => [
            self::TYPE_HERO,
            self::TYPE_RICH_TEXT,
            self::TYPE_CERTIFIED_PEOPLE,
            self::TYPE_PARTNERS,
        ],
        'management' => [self::TYPE_PEOPLE_LIST],
        'experts' => [self::TYPE_PEOPLE_LIST],
        'portfolio' => [self::TYPE_PORTFOLIO_LIST],
        'services' => [self::TYPE_SERVICE_LIST],
        'blog' => [self::TYPE_POST_LIST, self::TYPE_FOUNDER_CARDS],
        'contact' => [self::TYPE_CONTACT_CARDS],
    ];

    /**
     * Pilihan ikon kartu Tentang Kami.
     *
     * @var array<string, string>
     */
    public const ICONS = [
        'people' => 'Orang / tim',
        'check' => 'Centang',
        'shield' => 'Perisai',
        'lightbulb' => 'Lampu ide',
        'globe' => 'Bumi / lingkungan',
    ];

    /**
     * Bentuk SVG (path) tiap ikon kartu Tentang Kami, disalin dari website lama.
     *
     * @var array<string, string>
     */
    public const ICON_PATHS = [
        'people' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
        'check' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        'shield' => 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z',
        'lightbulb' => 'M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z',
        'globe' => 'M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
    ];

    protected $fillable = ['page_id', 'type', 'eyebrow', 'heading', 'body', 'data', 'media_path', 'sort_order', 'is_visible'];

    protected function casts(): array
    {
        return [
            'eyebrow' => 'array',
            'heading' => 'array',
            'body' => 'array',
            'data' => 'array',
            'sort_order' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PageSection $section): void {
            // Cegah blok kedua untuk jenis yang hanya boleh satu kali.
            $section->pastikanBukanDuplikat();

            // Bagian baru masuk urutan paling akhir di halamannya.
            if (! $section->sort_order) {
                $section->sort_order = (int) static::withTrashed()
                    ->where('page_id', $section->page_id)
                    ->max('sort_order') + 1;
            }
        });

        // Jaga bila jenis/halaman diubah lewat kode: tetap tidak boleh ada kembar.
        static::updating(function (PageSection $section): void {
            if ($section->isDirty(['page_id', 'type'])) {
                $section->pastikanBukanDuplikat((int) $section->getKey());
            }
        });

        // Bila sebuah blok tunggal diaktifkan, blok kembar lama disembunyikan
        // (tidak dihapus) supaya yang diedit admin pasti yang tampil di website.
        static::saved(function (PageSection $section): void {
            $section->rapikanKembarTampil();
        });
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /**
     * Daftar jenis blok tunggal untuk halaman berkunci tertentu.
     *
     * @return array<int, string>
     */
    public static function singletonTypes(?string $pageKey): array
    {
        return $pageKey !== null ? (self::SINGLETON_BY_PAGE[$pageKey] ?? []) : [];
    }

    public static function isSingleton(?string $pageKey, string $type): bool
    {
        return in_array($type, self::singletonTypes($pageKey), true);
    }

    /**
     * Saring bagian yang siap ditampilkan: untuk jenis blok tunggal, hanya
     * bagian pertama yang lolos (data kembar lama tidak ikut dirender).
     * Urutan koleksi dipertahankan sesuai sort_order dari database.
     *
     * @param  Collection<int, PageSection>  $sections
     * @return Collection<int, PageSection>
     */
    public static function displayed(Collection $sections, ?string $pageKey): Collection
    {
        if (self::singletonTypes($pageKey) === []) {
            return $sections->values();
        }

        $terpakai = [];

        return $sections->filter(function (PageSection $section) use (&$terpakai, $pageKey): bool {
            if (! self::isSingleton($pageKey, (string) $section->type)) {
                return true;
            }

            if (isset($terpakai[$section->type])) {
                return false;
            }

            $terpakai[$section->type] = true;

            return true;
        })->values();
    }

    /**
     * Apakah bagian ini benar-benar tampil di website saat ini?
     */
    public function isAktifTampil(): bool
    {
        if (! $this->is_visible || $this->trashed()) {
            return false;
        }

        $pageKey = Page::query()->whereKey($this->page_id)->value('key');

        if (! self::isSingleton(is_string($pageKey) ? $pageKey : null, (string) $this->type)) {
            return true;
        }

        $pertama = static::query()
            ->where('page_id', $this->page_id)
            ->where('type', $this->type)
            ->where('is_visible', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->value('id');

        return (int) $pertama === (int) $this->getKey();
    }

    protected function pastikanBukanDuplikat(?int $kecualiId = null): void
    {
        $pageKey = Page::query()->whereKey($this->page_id)->value('key');

        if (! self::isSingleton(is_string($pageKey) ? $pageKey : null, (string) $this->type)) {
            return;
        }

        $ada = static::query()
            ->where('page_id', $this->page_id)
            ->where('type', $this->type)
            ->when($kecualiId !== null, fn (Builder $query): Builder => $query->whereKeyNot($kecualiId))
            ->exists();

        if (! $ada) {
            return;
        }

        $label = self::TYPE_LABELS[$this->type] ?? (string) $this->type;

        throw ValidationException::withMessages([
            'type' => "Bagian \"{$label}\" sudah ada di halaman ini. Ubah bagian yang sudah ada agar perubahan pasti tampil di website.",
        ]);
    }

    protected function rapikanKembarTampil(): void
    {
        if (! $this->is_visible) {
            return;
        }

        $pageKey = Page::query()->whereKey($this->page_id)->value('key');

        if (! self::isSingleton(is_string($pageKey) ? $pageKey : null, (string) $this->type)) {
            return;
        }

        static::query()
            ->where('page_id', $this->page_id)
            ->where('type', $this->type)
            ->where('is_visible', true)
            ->whereKeyNot($this->getKey())
            ->update(['is_visible' => false]);
    }

    /**
     * Jenis blok yang boleh dipilih untuk sebuah halaman.
     *
     * @return array<int, string>
     */
    public static function allowedTypes(?string $pageKey): array
    {
        if ($pageKey !== null && isset(self::ALLOWED_BY_PAGE[$pageKey])) {
            return self::ALLOWED_BY_PAGE[$pageKey];
        }

        return self::ALLOWED_CUSTOM;
    }

    /**
     * Jenis blok yang masih bisa ditambahkan ke halaman (blok tunggal yang
     * sudah ada tidak ditawarkan lagi).
     *
     * @return array<int, string>
     */
    public static function availableTypes(Page $page): array
    {
        $jenis = self::allowedTypes($page->key);
        $tunggal = self::singletonTypes($page->key);

        if ($tunggal === []) {
            return $jenis;
        }

        $terpakai = static::query()
            ->where('page_id', $page->id)
            ->whereIn('type', $tunggal)
            ->pluck('type')
            ->all();

        return array_values(array_diff($jenis, $terpakai));
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? (string) $this->type;
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    /**
     * Daftar paragraf dari kolom body (menerima daftar paragraf maupun objek lama).
     *
     * @return array<int, mixed>
     */
    public function paragraphs(): array
    {
        $body = $this->body;

        if (! is_array($body) || $body === []) {
            return [];
        }

        if (array_key_exists('id', $body) || array_key_exists('en', $body)) {
            return [$body];
        }

        return array_values(array_filter($body, fn (mixed $paragraf): bool => $paragraf !== null && $paragraf !== ''));
    }

    /**
     * Ringkasan singkat isi bagian untuk kolom tabel admin.
     */
    public function ringkasan(): string
    {
        $teks = trim((string) ($this->t('heading') ?? ''));

        if ($teks === '') {
            $teks = trim((string) ($this->t('eyebrow') ?? ''));
        }

        if ($teks === '') {
            $locale = app()->getLocale();

            foreach ($this->paragraphs() as $paragraf) {
                if (is_array($paragraf)) {
                    $isi = $paragraf[$locale] ?? $paragraf['id'] ?? null;
                } else {
                    $isi = is_string($paragraf) ? $paragraf : null;
                }

                if (filled($isi)) {
                    $teks = trim((string) $isi);

                    break;
                }
            }
        }

        return $teks !== '' ? $teks : '—';
    }

    public function moveUp(): bool
    {
        return $this->move(-1);
    }

    public function moveDown(): bool
    {
        return $this->move(1);
    }

    public function canMoveUp(): bool
    {
        return $this->hasNeighbour(-1);
    }

    public function canMoveDown(): bool
    {
        return $this->hasNeighbour(1);
    }

    /**
     * Geser satu langkah di dalam halaman yang sama, lalu nomori ulang 1..N.
     */
    protected function move(int $direction): bool
    {
        $ids = static::query()
            ->where('page_id', $this->page_id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $index = array_search($this->getKey(), $ids, true);

        if ($index === false) {
            return false;
        }

        $target = $index + $direction;

        if ($target < 0 || $target >= count($ids)) {
            return false;
        }

        [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];

        DB::transaction(function () use ($ids): void {
            foreach ($ids as $i => $id) {
                static::query()->whereKey($id)->update(['sort_order' => $i + 1]);
            }
        });

        $this->refresh();

        return true;
    }

    /**
     * Nomori ulang urutan bagian satu halaman menjadi 1..N.
     */
    public static function renumber(int $pageId): void
    {
        $ids = static::query()
            ->where('page_id', $pageId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        DB::transaction(function () use ($ids): void {
            foreach ($ids as $i => $id) {
                static::query()->whereKey($id)->update(['sort_order' => $i + 1]);
            }
        });
    }

    /**
     * Apakah ada bagian lain di halaman yang sama tepat di atas (-1) atau di bawah (1)?
     */
    protected function hasNeighbour(int $direction): bool
    {
        $operator = $direction < 0 ? '<' : '>';

        return static::query()
            ->where('page_id', $this->page_id)
            ->where(function (Builder $query) use ($operator): void {
                $query->where('sort_order', $operator, $this->sort_order)
                    ->orWhere(function (Builder $query) use ($operator): void {
                        $query->where('sort_order', $this->sort_order)
                            ->where('id', $operator, $this->id);
                    });
            })
            ->exists();
    }
}
