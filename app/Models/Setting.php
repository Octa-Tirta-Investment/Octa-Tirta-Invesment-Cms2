<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use App\Support\Contacts;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory, HasTranslations, LogsActivity;

    protected $fillable = ['group', 'key', 'value'];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn (): mixed => static::flushCache());
        static::deleted(fn (): mixed => static::flushCache());
    }

    /**
     * Semua pengaturan dalam satu kueri per permintaan (Tahap 7B: hindari
     * puluhan kueri berulang di header/footer). Disimpan di container Laravel
     * supaya otomatis bersih di tiap permintaan/tes.
     *
     * @return array<string, mixed>
     */
    public static function allValues(): array
    {
        $kunci = 'octa.settings';

        if (! app()->bound($kunci)) {
            $data = [];

            foreach (static::query()->get() as $setting) {
                $data[(string) $setting->key] = $setting->value;
            }

            app()->instance($kunci, $data);
        }

        return app($kunci);
    }

    public static function flushCache(): void
    {
        app()->forgetInstance('octa.settings');
    }

    /**
     * Nilai mentah sebuah kunci (bisa string, angka, boolean, atau array dwibahasa).
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $semua = static::allValues();

        if (array_key_exists($key, $semua) && $semua[$key] !== null) {
            return $semua[$key];
        }

        return $default;
    }

    /**
     * Nilai teks dwibahasa sebuah kunci, memakai bahasa aktif dengan fallback "id".
     *
     * Namanya "text" (bukan "t") karena t() adalah method trait untuk satu kolom model.
     */
    public static function text(string $key, ?string $locale = null): ?string
    {
        $nilai = static::allValues()[$key] ?? null;

        if ($nilai === null) {
            return null;
        }

        if (! is_array($nilai)) {
            return is_string($nilai) ? $nilai : (string) $nilai;
        }

        $locale ??= app()->getLocale();

        foreach ([$locale, 'id'] as $bahasa) {
            $teks = $nilai[$bahasa] ?? null;

            if (is_string($teks) && trim($teks) !== '') {
                return $teks;
            }
        }

        return null;
    }

    public static function enabled(string $key): bool
    {
        return (bool) static::get($key, false);
    }

    /**
     * Simpan (atau perbarui) satu pengaturan dari halaman admin.
     */
    public static function set(string $key, mixed $value, string $group = 'umum'): void
    {
        static::query()->updateOrCreate(['key' => $key], ['group' => $group, 'value' => $value]);
    }

    /**
     * Tautan wa.me dari nomor WhatsApp tersimpan (selalu format 628...).
     */
    public static function whatsappLink(): ?string
    {
        return Contacts::whatsappLink(static::get('whatsapp_number'));
    }

    /**
     * Tautan email (Gmail compose, seperti website lama).
     */
    public static function emailLink(): ?string
    {
        return Contacts::emailLink(static::get('email'));
    }

    /**
     * URL YouTube; null bila kosong sehingga tombolnya disembunyikan.
     */
    public static function youtubeUrl(): ?string
    {
        return Contacts::youtubeUrl(static::get('youtube_url'));
    }
}
