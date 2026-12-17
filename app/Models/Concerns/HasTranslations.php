<?php

namespace App\Models\Concerns;

trait HasTranslations
{
    /**
     * Ambil teks dwibahasa dari kolom JSON {"id": "...", "en": "..."}.
     *
     * Bahasa aktif diambil dari app()->getLocale(). Jika teks untuk bahasa itu
     * kosong atau tidak ada, dipakai versi "id" (AGENTS.md aturan 6).
     */
    public function t(string $field, ?string $locale = null): ?string
    {
        $value = $this->getAttribute($field);

        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : $value;
        }

        if (! is_array($value)) {
            return is_string($value) ? $value : null;
        }

        $locale ??= app()->getLocale();

        foreach ([$locale, 'id'] as $lang) {
            $text = $value[$lang] ?? null;

            if (is_string($text) && trim($text) !== '') {
                return $text;
            }
        }

        return null;
    }
}
