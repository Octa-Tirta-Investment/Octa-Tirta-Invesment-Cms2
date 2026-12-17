<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Category extends Model
{
    use HasFactory, HasTranslations, LogsActivity, SoftDeletes;

    protected $fillable = ['slug', 'name', 'sort_order'];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Kategori baru selalu masuk urutan paling akhir; slug terisi otomatis
        // dari nama Indonesia kalau belum diisi (mis. dibuat dari form tulisan).
        static::creating(function (Category $category): void {
            if (! $category->sort_order) {
                $category->sort_order = (int) static::withTrashed()->max('sort_order') + 1;
            }

            if (blank($category->slug)) {
                $nama = $category->name;
                $judul = is_array($nama) ? (string) ($nama['id'] ?? $nama['en'] ?? '') : (string) $nama;
                $category->slug = static::uniqueSlug($judul);
            }
        });

        // Kategori yang dihapus (masuk Sampah) dikosongkan dari tulisan yang memakainya,
        // supaya tulisan tidak menunjuk kategori yang tidak ada.
        static::deleting(function (Category $category): void {
            Post::query()
                ->where('category_id', $category->getKey())
                ->update(['category_id' => null]);
        });
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * Urutan tampil: sort_order kecil lebih dulu, id sebagai penentu kalau sama.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Slug unik dari nama: "bisnis", kalau sudah dipakai jadi "bisnis-2", dst.
     */
    public static function uniqueSlug(string $nama, ?int $ignoreId = null): string
    {
        $dasar = Str::slug($nama) ?: 'kategori';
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
