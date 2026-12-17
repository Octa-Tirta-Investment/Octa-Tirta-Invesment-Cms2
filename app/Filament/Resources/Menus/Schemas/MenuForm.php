<?php

namespace App\Filament\Resources\Menus\Schemas;

use App\Filament\Support\Bilingual;
use App\Models\MenuItem;
use App\Models\Page;
use App\Support\Urls;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

/**
 * Form menu header/footer (Tahap 6A / NAV-1).
 *
 * Satu item menu menuju halaman dari database (page_id) ATAU URL bebas.
 * Submenu hanya satu tingkat: induk harus menu utama di lokasi yang sama,
 * dan item yang sudah punya submenu tidak bisa dijadikan submenu.
 */
class MenuForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2)
                    ->schema([
                        Select::make('location')
                            ->label('Lokasi')
                            ->options(MenuItem::LOCATION_LABELS)
                            ->default(MenuItem::LOCATION_HEADER)
                            ->required()
                            ->native(false)
                            ->selectablePlaceholder(false)
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('parent_id', null))
                            ->disabled(fn (?MenuItem $record): bool => $record !== null && ($record->hasChildren() || $record->isChild()))
                            ->helperText(fn (?MenuItem $record): ?string => match (true) {
                                $record !== null && $record->hasChildren() => 'Lokasi tidak bisa diubah karena menu ini punya submenu.',
                                $record !== null && $record->isChild() => 'Lokasi mengikuti menu induknya.',
                                default => 'Header = navigasi atas; Footer = tautan cepat di footer.',
                            }),

                        Toggle::make('is_visible')
                            ->label('Tampil')
                            ->default(true)
                            ->helperText('Matikan untuk menyembunyikan menu tanpa menghapus.'),
                    ]),

                Bilingual::tabs('label', fn (string $locale): TextInput => TextInput::make("label.{$locale}")
                    ->label('Label menu')
                    ->required($locale === 'id')
                    ->maxLength(60)
                    ->placeholder($locale === 'id' ? 'Contoh: Tentang Kami' : 'e.g. About Us')
                    ->validationMessages([
                        'required' => 'Label menu (Indonesia) wajib diisi.',
                        'max' => 'Label menu maksimal 60 huruf.',
                    ])),

                Grid::make(2)
                    ->schema([
                        Select::make('page_id')
                            ->label('Halaman dari website')
                            ->options(fn (): array => Page::query()->orderBy('id')->get()
                                ->mapWithKeys(fn (Page $page): array => [
                                    $page->id => ($page->t('title') ?: $page->key ?: $page->slug).' ('.Urls::pagePath($page).')',
                                ])
                                ->all())
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->nullable()
                            ->placeholder('— Tidak memilih halaman —')
                            ->helperText('Pilih halaman supaya tautan selalu mengikuti alamat halaman (termasuk versi /en).')
                            ->rule(static function (): Closure {
                                return static function (string $attribute, mixed $value, Closure $fail): void {
                                    if (filled($value) && ! Page::query()->whereKey($value)->exists()) {
                                        $fail('Halaman yang dipilih tidak ditemukan.');
                                    }
                                };
                            }),

                        TextInput::make('url')
                            ->label('atau URL bebas')
                            ->maxLength(255)
                            ->placeholder('https://... atau mailto:... atau hubungi.html')
                            ->helperText('Dipakai bila tidak memilih halaman. Alamat .html website lama otomatis dialihkan ke alamat baru.')
                            ->required(fn (Get $get): bool => blank($get('page_id')))
                            ->validationMessages([
                                'required' => 'Pilih halaman atau isi URL bebas (salah satu).',
                                'max' => 'URL bebas maksimal 255 huruf.',
                            ])
                            ->rule(static function (): Closure {
                                return static function (string $attribute, mixed $value, Closure $fail): void {
                                    $url = trim((string) $value);

                                    if ($url === '') {
                                        return;
                                    }

                                    // Alamat .html website lama (mis. hubungi.html) tetap boleh.
                                    $htmlLama = isset(Urls::REDIRECTS[strtolower(basename((string) parse_url($url, PHP_URL_PATH)))]);

                                    if (! preg_match('~^(https?://|mailto:|tel:|/|#)~i', $url) && ! $htmlLama) {
                                        $fail('URL harus diawali http://, https://, mailto:, tel:, /, atau # (atau nama berkas .html lama).');
                                    }
                                };
                            }),
                    ]),

                Select::make('parent_id')
                    ->label('Induk (opsional)')
                    ->options(fn (Get $get, ?MenuItem $record): array => MenuItem::parentOptions($get('location'), $record?->getKey()))
                    ->searchable()
                    ->native(false)
                    ->nullable()
                    ->placeholder('— Menu utama —')
                    ->disabled(fn (?MenuItem $record): bool => $record?->hasChildren() ?? false)
                    ->helperText(fn (?MenuItem $record): ?string => $record?->hasChildren()
                        ? 'Menu ini punya submenu, jadi tidak bisa dijadikan submenu.'
                        : 'Kosongkan untuk menu utama. Submenu hanya satu tingkat: pilih salah satu menu utama di lokasi yang sama.')
                    ->rule(static function (Get $get, ?MenuItem $record): Closure {
                        return static function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                            if (blank($value)) {
                                return;
                            }

                            $induk = MenuItem::query()->find($value);

                            if (! $induk
                                || ($record && $induk->getKey() === $record->getKey())
                                || $induk->parent_id !== null
                                || $induk->location !== $get('location')) {
                                $fail('Induk harus menu utama di lokasi yang sama (submenu hanya satu tingkat).');
                            }

                            if ($record && $record->hasChildren()) {
                                $fail('Menu yang sudah punya submenu tidak bisa dijadikan submenu.');
                            }
                        };
                    }),
            ]);
    }
}
