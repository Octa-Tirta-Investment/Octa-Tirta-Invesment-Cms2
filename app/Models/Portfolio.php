<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use App\Support\Urls;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Portfolio extends Model
{
    use HasFactory, HasTranslations, LogsActivity, SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    /**
     * Label status di admin.
     *
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draf',
        self::STATUS_PUBLISHED => 'Terbit',
    ];

    public const BLOCK_RICH_TEXT = 'rich_text';

    public const BLOCK_BULLET_LIST = 'bullet_list';

    public const BLOCK_PROCESS_STEPS = 'process_steps';

    public const BLOCK_COMPARISON_TABLE = 'comparison_table';

    public const BLOCK_IMAGE = 'image';

    /**
     * Label jenis blok konten proyek.
     *
     * @var array<string, string>
     */
    public const BLOCK_TYPES = [
        self::BLOCK_RICH_TEXT => 'Teks',
        self::BLOCK_BULLET_LIST => 'Daftar poin',
        self::BLOCK_PROCESS_STEPS => 'Langkah proses',
        self::BLOCK_COMPARISON_TABLE => 'Tabel perbandingan',
        self::BLOCK_IMAGE => 'Gambar',
    ];

    protected $fillable = [
        'slug', 'title', 'category', 'summary', 'blocks', 'client', 'location',
        'capacity', 'year', 'cover_path', 'status', 'is_featured', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'category' => 'array',
            'summary' => 'array',
            'blocks' => 'array',
            'year' => 'integer',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Proyek baru selalu masuk urutan paling akhir.
        static::creating(function (Portfolio $portfolio): void {
            if (! $portfolio->sort_order) {
                $portfolio->sort_order = (int) static::withTrashed()->max('sort_order') + 1;
            }
        });
    }

    public function images(): HasMany
    {
        return $this->hasMany(PortfolioImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Proyek yang boleh tampil di website: status Terbit.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    /**
     * Urutan tampil: sort_order kecil lebih dulu, id sebagai penentu kalau nilainya sama.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? (string) $this->status;
    }

    public function statusColor(): string
    {
        return $this->status === self::STATUS_PUBLISHED ? 'success' : 'gray';
    }

    /**
     * Alamat detail proyek: /portofolio/{slug}.
     */
    public function url(): string
    {
        return Urls::portfolio($this);
    }

    /**
     * Slug unik dari judul: "proyek-uji", kalau sudah dipakai jadi "proyek-uji-2", dst.
     * Data di Sampah ikut dihitung supaya tautan lama tidak bertabrakan.
     */
    public static function uniqueSlug(string $judul, ?int $ignoreId = null): string
    {
        $dasar = Str::slug($judul) ?: 'proyek';
        $slug = $dasar;
        $nomor = 2;

        while (static::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $query): Builder => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $dasar.'-'.$nomor++;
        }

        return $slug;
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
     * Geser satu langkah (-1 naik, 1 turun), lalu nomori ulang 1..N.
     */
    protected function move(int $direction): bool
    {
        $ids = static::query()->ordered()->pluck('id')->all();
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
     * Apakah ada proyek lain tepat di atas (-1) atau di bawah (1)?
     */
    protected function hasNeighbour(int $direction): bool
    {
        $operator = $direction < 0 ? '<' : '>';

        return static::query()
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
