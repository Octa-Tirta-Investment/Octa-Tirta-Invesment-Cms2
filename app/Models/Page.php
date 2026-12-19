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
use Illuminate\Support\Str;

class Page extends Model
{
    use HasFactory, HasTranslations, LogsActivity, SoftDeletes;

    protected $fillable = ['key', 'slug', 'title', 'meta_title', 'meta_description', 'is_published'];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'meta_title' => 'array',
            'meta_description' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Item menu (header/footer) yang menunjuk ke halaman ini.
     */
    public function menuItems(): HasMany
    {
        return $this->hasMany(MenuItem::class);
    }

    /**
     * Halaman bawaan situs (beranda, tentang kami, dst.) tidak bisa dihapus
     * dan alamatnya terkunci.
     */
    public function isFixed(): bool
    {
        return $this->key !== null && array_key_exists($this->key, Urls::PATHS);
    }

    /**
     * Alamat publik halaman (ID; versi EN lewat Urls::page($page, 'en')).
     */
    public function url(): string
    {
        return Urls::page($this);
    }

    /**
     * Judul untuk <title>: meta title kalau diisi admin, kalau kosong
     * "Judul halaman • Nama perusahaan".
     */
    public function metaTitle(): string
    {
        $meta = trim((string) ($this->t('meta_title') ?? ''));

        if ($meta !== '') {
            return $meta;
        }

        $judul = (string) ($this->t('title') ?: $this->slug);
        $perusahaan = trim((string) (Setting::text('company_name') ?? ''));

        return $perusahaan !== '' ? "{$judul} • {$perusahaan}" : $judul;
    }

    /**
     * Deskripsi untuk <meta name="description">; null kalau admin mengosongkan.
     */
    public function metaDescription(): ?string
    {
        $deskripsi = trim((string) ($this->t('meta_description') ?? ''));

        return $deskripsi !== '' ? $deskripsi : null;
    }

    /**
     * Slug unik dari judul: "karier", kalau sudah dipakai jadi "karier-2", dst.
     * Data di Sampah ikut dihitung supaya alamat lama tidak bertabrakan.
     */
    public static function uniqueSlug(string $judul, ?int $ignoreId = null): string
    {
        $dasar = Str::slug($judul) ?: 'halaman';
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
}
