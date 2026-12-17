<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class PersonPlacement extends Model
{
    use HasFactory, HasTranslations, LogsActivity, SoftDeletes;

    public const GROUP_MANAGEMENT = 'management';

    public const GROUP_EXPERT = 'expert';

    public const GROUP_CERTIFIED = 'certified';

    /**
     * Label bagian di menu admin.
     */
    public const GROUP_LABELS = [
        self::GROUP_MANAGEMENT => 'Manajemen',
        self::GROUP_EXPERT => 'Tim Ahli',
        self::GROUP_CERTIFIED => 'Bersertifikat',
    ];

    public const MIN_LEVEL = 1;

    public const MAX_LEVEL = 5;

    protected $fillable = ['person_id', 'group', 'position_title', 'level', 'sort_order', 'photo_override_path', 'is_visible'];

    protected function casts(): array
    {
        return [
            'position_title' => 'array',
            'level' => 'integer',
            'sort_order' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Baris baru masuk urutan terakhir pada tingkat yang sama.
        static::creating(function (PersonPlacement $placement): void {
            if (! $placement->level) {
                $placement->level = self::MIN_LEVEL;
            }

            if (! $placement->sort_order) {
                $placement->sort_order = (int) static::withTrashed()
                    ->where('group', $placement->group)
                    ->where('level', $placement->level)
                    ->max('sort_order') + 1;
            }
        });
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    /**
     * Urutan tampil: tingkat paling atas dulu, lalu sort_order.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('level')->orderBy('sort_order')->orderBy('id');
    }

    public function scopeInGroup(Builder $query, string $group): Builder
    {
        return $query->where('group', $group);
    }

    /**
     * Tukar posisi dengan tetangga di tingkat yang sama (naik = -1, turun = 1),
     * lalu nomori ulang 1..N supaya urutan selalu rapi.
     */
    public function moveUp(): bool
    {
        return $this->moveWithinLevel(-1);
    }

    public function moveDown(): bool
    {
        return $this->moveWithinLevel(1);
    }

    public function canMoveUp(): bool
    {
        return $this->hasNeighbourInLevel(-1);
    }

    public function canMoveDown(): bool
    {
        return $this->hasNeighbourInLevel(1);
    }

    /**
     * Pindah ke tingkat atasnya (level - 1); masuk urutan terakhir tingkat tujuan.
     */
    public function moveLevelUp(): bool
    {
        return $this->moveToLevel($this->level - 1);
    }

    /**
     * Pindah ke tingkat bawahnya (level + 1); masuk urutan terakhir tingkat tujuan.
     */
    public function moveLevelDown(): bool
    {
        return $this->moveToLevel($this->level + 1);
    }

    public function canMoveLevelUp(): bool
    {
        return $this->level > self::MIN_LEVEL;
    }

    public function canMoveLevelDown(): bool
    {
        return $this->level < self::MAX_LEVEL;
    }

    protected function moveWithinLevel(int $direction): bool
    {
        $ids = static::query()
            ->where('group', $this->group)
            ->where('level', $this->level)
            ->ordered()
            ->pluck('id')
            ->all();

        $index = array_search($this->getKey(), $ids, true);
        $target = $index === false ? false : $index + $direction;

        if ($index === false || $target < 0 || $target >= count($ids)) {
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

    protected function moveToLevel(int $level): bool
    {
        if ($level < self::MIN_LEVEL || $level > self::MAX_LEVEL || $level === $this->level) {
            return false;
        }

        DB::transaction(function () use ($level): void {
            $levelAsal = $this->level;

            $terakhir = (int) static::query()
                ->where('group', $this->group)
                ->where('level', $level)
                ->max('sort_order');

            $this->update(['level' => $level, 'sort_order' => $terakhir + 1]);

            // Rapikan nomor tingkat asal supaya tetap 1..N.
            $ids = static::query()
                ->where('group', $this->group)
                ->where('level', $levelAsal)
                ->ordered()
                ->pluck('id')
                ->all();

            foreach ($ids as $i => $id) {
                static::query()->whereKey($id)->update(['sort_order' => $i + 1]);
            }
        });

        return true;
    }

    protected function hasNeighbourInLevel(int $direction): bool
    {
        $operator = $direction < 0 ? '<' : '>';

        return static::query()
            ->where('group', $this->group)
            ->where('level', $this->level)
            ->where(function (Builder $query) use ($operator): void {
                $query->where('sort_order', $operator, $this->sort_order)
                    ->orWhere(function (Builder $query) use ($operator): void {
                        $query->where('sort_order', $this->sort_order)
                            ->where('id', $operator, $this->id);
                    });
            })
            ->exists();
    }

    /**
     * Pecah jabatan sesuai tampilan website lama:
     * "Founder, Board of Director" -> role "Founder" + badge "Board of Director".
     * Tanpa koma -> semuanya jadi badge.
     *
     * @return array{role: ?string, badge: ?string}
     */
    public function roleParts(?string $locale = null): array
    {
        $judul = $this->t('position_title', $locale);

        if (blank($judul)) {
            return ['role' => null, 'badge' => null];
        }

        if (str_contains($judul, ',')) {
            [$role, $badge] = array_map('trim', explode(',', $judul, 2));

            return [
                'role' => filled($role) ? $role : null,
                'badge' => filled($badge) ? $badge : null,
            ];
        }

        return ['role' => null, 'badge' => trim($judul)];
    }
}
