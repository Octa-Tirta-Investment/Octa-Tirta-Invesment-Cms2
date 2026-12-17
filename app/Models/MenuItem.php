<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class MenuItem extends Model
{
    use HasFactory, HasTranslations, LogsActivity, SoftDeletes;

    public const LOCATION_HEADER = 'header';

    public const LOCATION_FOOTER = 'footer';

    /**
     * Label lokasi menu di admin.
     *
     * @var array<string, string>
     */
    public const LOCATION_LABELS = [
        self::LOCATION_HEADER => 'Header',
        self::LOCATION_FOOTER => 'Footer',
    ];

    protected $fillable = ['location', 'parent_id', 'label', 'page_id', 'url', 'sort_order', 'is_visible'];

    protected function casts(): array
    {
        return [
            'label' => 'array',
            'sort_order' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Menu baru masuk urutan paling akhir di antara saudara (lokasi + induk sama).
        static::creating(function (MenuItem $menu): void {
            if (! $menu->sort_order) {
                $menu->sort_order = (int) static::withTrashed()
                    ->where('location', $menu->location)
                    ->where('parent_id', $menu->parent_id)
                    ->max('sort_order') + 1;
            }
        });

        // Menghapus menu induk ikut memindahkan semua submenunya ke Sampah.
        static::deleting(function (MenuItem $menu): void {
            if ($menu->parent_id !== null) {
                return;
            }

            static::query()
                ->where('parent_id', $menu->getKey())
                ->get()
                ->each(fn (MenuItem $anak) => $anak->delete());
        });

        // Memulihkan menu induk ikut memulihkan submenu yang ikut terhapus.
        static::restored(function (MenuItem $menu): void {
            if ($menu->parent_id !== null) {
                return;
            }

            static::onlyTrashed()
                ->where('parent_id', $menu->getKey())
                ->get()
                ->each(fn (MenuItem $anak) => $anak->restore());
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'parent_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function hasChildren(): bool
    {
        return $this->children()->exists();
    }

    public function isChild(): bool
    {
        return $this->parent_id !== null;
    }

    public function locationLabel(): string
    {
        return self::LOCATION_LABELS[$this->location] ?? (string) $this->location;
    }

    /**
     * Pilihan induk untuk form menu: menu utama (tanpa induk) di lokasi yang sama.
     *
     * @return array<int, string>
     */
    public static function parentOptions(?string $location, ?int $ignoreId = null): array
    {
        return static::query()
            ->where('location', $location)
            ->whereNull('parent_id')
            ->when($ignoreId !== null, fn (Builder $query): Builder => $query->whereKeyNot($ignoreId))
            ->ordered()
            ->get()
            ->mapWithKeys(fn (MenuItem $menu): array => [
                $menu->id => $menu->t('label') ?: 'Menu #'.$menu->id,
            ])
            ->all();
    }

    /**
     * Urutan tampil: sort_order kecil lebih dulu, id sebagai penentu kalau nilainya sama.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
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
     * Geser satu langkah di antara saudara (lokasi + induk sama), lalu nomori ulang 1..N.
     */
    protected function move(int $direction): bool
    {
        $ids = static::query()
            ->where('location', $this->location)
            ->where('parent_id', $this->parent_id)
            ->ordered()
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
     * Apakah ada saudara lain tepat di atas (-1) atau di bawah (1)?
     */
    protected function hasNeighbour(int $direction): bool
    {
        $operator = $direction < 0 ? '<' : '>';

        return static::query()
            ->where('location', $this->location)
            ->where('parent_id', $this->parent_id)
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
