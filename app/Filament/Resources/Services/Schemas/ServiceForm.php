<?php

namespace App\Filament\Resources\Services\Schemas;

use App\Filament\Support\Bilingual;
use App\Filament\Support\ImageUpload;
use App\Models\Service;
use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Isi layanan')
                    ->schema([
                        Bilingual::tabs('title', fn (string $locale): TextInput => TextInput::make("title.{$locale}")
                            ->label('Judul layanan')
                            ->required($locale === 'id')
                            ->maxLength(160)
                            ->live(onBlur: true)
                            ->afterStateUpdated(self::slugUpdater($locale))
                            ->placeholder($locale === 'id' ? 'Contoh: Instalasi WTP, STP, WWTP' : 'e.g. WTP, STP, WWTP Installation')
                            ->validationMessages([
                                'required' => 'Judul (Indonesia) wajib diisi.',
                                'max' => 'Judul maksimal 160 huruf.',
                            ])),

                        Hidden::make('slug_auto')->default(true),

                        TextInput::make('slug')
                            ->label('Slug (alamat)')
                            ->maxLength(160)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set): void {
                                $set('slug_auto', false);
                            })
                            ->unique(ignoreRecord: true)
                            ->helperText('Otomatis dari judul Indonesia dan dijamin unik. Dipakai sebagai penanda layanan di database.')
                            ->validationMessages([
                                'max' => 'Slug maksimal 160 huruf.',
                                'unique' => 'Slug ini sudah dipakai layanan lain. Ganti dengan yang lain.',
                                'regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
                            ]),

                        Bilingual::tabs('summary', fn (string $locale): Textarea => Textarea::make("summary.{$locale}")
                            ->label('Deskripsi singkat')
                            ->rows(3)
                            ->required($locale === 'id')
                            ->maxLength(500)
                            ->validationMessages([
                                'required' => 'Deskripsi (Indonesia) wajib diisi.',
                                'max' => 'Deskripsi maksimal 500 huruf.',
                            ])),
                    ]),

                Section::make('Poin fitur (opsional)')
                    ->description('Daftar poin bernomor yang tampil di bawah deskripsi layanan. Contoh: 3 poin Perizinan. Layanan yang punya poin fitur tampil selebar dua kolom di halaman Layanan.')
                    ->schema([
                        Repeater::make('features')
                            ->label('Poin fitur')
                            ->defaultItems(0)
                            ->addActionLabel('Tambah poin')
                            ->reorderable()
                            ->schema([
                                Bilingual::tabs('fitur', fn (string $locale): TextInput => TextInput::make($locale)
                                    ->label('Poin')
                                    ->required($locale === 'id')
                                    ->maxLength(255)
                                    ->validationMessages([
                                        'required' => 'Poin (Indonesia) wajib diisi.',
                                        'max' => 'Poin maksimal 255 huruf.',
                                    ])),
                            ])
                            ->itemLabel(fn (array $state): string => (string) (($state['id'] ?? null) ?: 'Poin fitur')),
                    ]),

                Section::make('Gambar & tampilan')
                    ->schema([
                        ImageUpload::plain('image_path', 'Gambar layanan (opsional)', 'services')
                            ->helperText('JPG, PNG, atau WebP, maksimal 50 MB. Disarankan lebar 1200 px. Bila kosong, halaman Layanan memakai ikon bawaan layanan. Untuk mengganti, klik Hapus pada gambar lama lalu unggah yang baru.'),

                        Grid::make(2)
                            ->schema([
                                Toggle::make('is_visible')
                                    ->label('Tampil di halaman Layanan')
                                    ->default(true)
                                    ->helperText('Matikan untuk menyembunyikan layanan tanpa menghapus.'),

                                Toggle::make('show_in_footer')
                                    ->label('Tampil di footer')
                                    ->default(false)
                                    ->helperText('Judul layanan tampil di kolom "Layanan" pada footer semua halaman.'),
                            ]),
                    ]),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function siapkanSlug(array $data, ?Service $record): array
    {
        $judul = (string) ($data['title']['id'] ?? $data['title']['en'] ?? '');
        $slug = trim((string) ($data['slug'] ?? ''));
        $otomatis = (bool) ($data['slug_auto'] ?? false);

        if ($slug === '' || ($otomatis && $slug === $record?->slug)) {
            $data['slug'] = Service::uniqueSlug($judul, $record?->getKey());
        }

        return $data;
    }

    protected static function slugUpdater(string $locale): Closure
    {
        return function (?string $state, Get $get, Set $set, ?Service $record) use ($locale): void {
            if ($locale !== 'id' || ! $get('slug_auto')) {
                return;
            }

            if (blank($state)) {
                $set('slug', '');

                return;
            }

            $set('slug', Service::uniqueSlug((string) $state, $record?->getKey()));
            $set('slug_auto', true);
        };
    }
}
