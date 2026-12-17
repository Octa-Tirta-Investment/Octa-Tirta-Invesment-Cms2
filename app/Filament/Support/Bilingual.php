<?php

namespace App\Filament\Support;

use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

/**
 * Pembantu form dwibahasa: dua tab "Indonesia | English" untuk satu kolom JSON
 * {"id": "...", "en": "..."} (lihat docs/database.md §1).
 */
class Bilingual
{
    /**
     * @param  callable(string $locale): mixed  $buat  membuat komponen form untuk satu bahasa
     * @param  string|null  $nama  nama komponen tab (bawaan "terjemahan-{$field}"; ganti bila $field bertitik)
     */
    public static function tabs(string $field, callable $buat, ?string $nama = null): Tabs
    {
        return Tabs::make($nama ?? "terjemahan-{$field}")
            ->tabs([
                Tab::make('Indonesia')->schema([$buat('id')]),
                Tab::make('English')->schema([$buat('en')]),
            ]);
    }
}
