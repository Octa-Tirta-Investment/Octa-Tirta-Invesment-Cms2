<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Service extends Model
{
    use HasFactory, HasTranslations, LogsActivity, SoftDeletes;

    /**
     * Bentuk SVG bawaan tiap layanan lama (disalin dari layanan.html).
     *
     * @var array<string, array<int, string>>
     */
    public const ICON_PATHS = [
        'instalasi-wtp-stp-wwtp' => [
            'M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z',
        ],
        'sistem-ipal-industri' => [
            'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
        ],
        'maintenance-service' => [
            'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z',
            'M15 12a3 3 0 11-6 0 3 3 0 016 0z',
        ],
        'peralatan-reverse-osmosis' => [
            'M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4',
        ],
        'perizinan' => [
            'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        ],
    ];

    /**
     * Ikon bawaan untuk layanan baru yang tidak punya gambar.
     *
     * @var array<int, string>
     */
    public const ICON_DEFAULT = [
        'M12 2.69l5.66 5.66a8 8 0 11-11.31 0z',
    ];

    protected $fillable = ['slug', 'title', 'summary', 'body', 'features', 'image_path', 'sort_order', 'is_visible', 'show_in_footer'];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'summary' => 'array',
            'body' => 'array',
            'features' => 'array',
            'sort_order' => 'integer',
            'is_visible' => 'boolean',
            'show_in_footer' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Layanan baru selalu masuk urutan paling akhir.
        static::creating(function (Service $service): void {
            if (! $service->sort_order) {
                $service->sort_order = (int) static::withTrashed()->max('sort_order') + 1;
            }
        });
    }

    /**
     * Bentuk SVG ikon layanan: ikon lama sesuai slug, atau ikon umum.
     *
     * @return array<int, string>
     */
    public function iconPaths(): array
    {
        return self::ICON_PATHS[$this->slug] ?? self::ICON_DEFAULT;
    }

    /**
     * Hanya layanan yang dicentang "Tampil".
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    /**
     * Layanan yang tampil di kolom footer.
     */
    public function scopeInFooter(Builder $query): Builder
    {
        return $query->where('show_in_footer', true);
    }

    /**
     * Urutan tampil: sort_order kecil lebih dulu, id sebagai penentu kalau nilainya sama.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Slug unik dari judul: "layanan-baru", kalau sudah dipakai jadi "layanan-baru-2", dst.
     */
    public static function uniqueSlug(string $judul, ?int $ignoreId = null): string
    {
        $dasar = Str::slug($judul) ?: 'layanan';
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
     * Apakah ada layanan lain tepat di atas (-1) atau di bawah (1)?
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
