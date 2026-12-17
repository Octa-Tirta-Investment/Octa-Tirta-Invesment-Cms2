<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Filament\Support\Bilingual;
use App\Models\Category;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Bilingual::tabs('name', fn (string $locale) => TextInput::make("name.{$locale}")
                    ->label('Nama kategori')
                    ->required($locale === 'id')
                    ->maxLength(80)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Get $get, Set $set, ?Category $record) use ($locale): void {
                        if ($locale !== 'id' || ! $get('slug_auto')) {
                            return;
                        }

                        if (blank($state)) {
                            $set('slug', '');

                            return;
                        }

                        $set('slug', Category::uniqueSlug((string) $state, $record?->getKey()));
                        $set('slug_auto', true);
                    })
                    ->placeholder($locale === 'id' ? 'Contoh: Kesehatan Air' : 'e.g. Water Health')
                    ->validationMessages([
                        'required' => 'Nama kategori (Indonesia) wajib diisi.',
                        'max' => 'Nama kategori maksimal 80 huruf.',
                    ])),

                // Penanda untuk tahu apakah slug masih ikut nama atau sudah diketik manual.
                Hidden::make('slug_auto')->default(true),

                TextInput::make('slug')
                    ->label('Slug (alamat)')
                    ->required()
                    ->maxLength(120)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Set $set): void {
                        $set('slug_auto', false);
                    })
                    ->unique(ignoreRecord: true)
                    ->helperText('Dipakai di alamat filter: /blog?kategori=slug. Terisi otomatis dari nama Indonesia; boleh diubah asal belum dipakai kategori lain.')
                    ->validationMessages([
                        'required' => 'Slug wajib diisi.',
                        'max' => 'Slug maksimal 120 huruf.',
                        'unique' => 'Slug ini sudah dipakai kategori lain. Ganti dengan yang lain.',
                        'regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
                    ])
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),
            ]);
    }
}
