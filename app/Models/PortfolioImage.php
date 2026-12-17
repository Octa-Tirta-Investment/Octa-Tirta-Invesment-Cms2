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

class PortfolioImage extends Model
{
    use HasFactory, HasTranslations, LogsActivity, SoftDeletes;

    protected $fillable = ['portfolio_id', 'image_path', 'caption', 'sort_order'];

    protected function casts(): array
    {
        return [
            'caption' => 'array',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PortfolioImage $image): void {
            if (! $image->sort_order) {
                $image->sort_order = (int) static::withTrashed()
                    ->where('portfolio_id', $image->portfolio_id)
                    ->max('sort_order') + 1;
            }
        });
    }

    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(Portfolio::class);
    }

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
     * Geser satu langkah di dalam galeri proyek yang sama, lalu nomori ulang 1..N.
     */
    protected function move(int $direction): bool
    {
        $ids = static::query()
            ->where('portfolio_id', $this->portfolio_id)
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

    protected function hasNeighbour(int $direction): bool
    {
        $operator = $direction < 0 ? '<' : '>';

        return static::query()
            ->where('portfolio_id', $this->portfolio_id)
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
