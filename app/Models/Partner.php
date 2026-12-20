<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Partner extends Model
{
    use HasFactory, HasTranslations, LogsActivity, SoftDeletes;

    protected $fillable = ['name', 'caption', 'logo_path', 'website_url', 'sort_order', 'is_visible'];

    protected function casts(): array
    {
        return [
            'caption' => 'array',
            'sort_order' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Mitra baru selalu masuk urutan paling akhir (Tahap 4A).
        static::creating(function (Partner $partner): void {
            if (! $partner->sort_order) {
                $partner->sort_order = (int) static::withTrashed()->max('sort_order') + 1;
            }
        });
    }

    /**
     * Hanya mitra yang dicentang "Tampil".
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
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
     * Geser satu langkah (-1 naik, 1 turun), lalu nomori ulang 1..N supaya
     * urutan selalu rapi walau ada nilai sort_order yang kembar.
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
     * Apakah ada mitra lain tepat di atas (-1) atau di bawah (1)?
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
