<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\Support\Bilingual;
use App\Models\MenuItem;
use App\Models\Page;
use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

/**
 * Form halaman (Tahap 6B): judul, slug, status terbit, posisi di menu
 * navigasi, dan meta SEO (SET-3). Isi halaman (bagian/blok) diatur di tabel
 * "Bagian halaman" pada halaman Ubah.
 */
class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Halaman')
                    ->schema([
                        Bilingual::tabs('title', fn (string $locale): TextInput => TextInput::make("title.{$locale}")
                            ->label('Judul halaman')
                            ->required($locale === 'id')
                            ->maxLength(160)
                            ->live(onBlur: true)
                            ->afterStateUpdated(self::slugUpdater($locale))
                            ->placeholder($locale === 'id' ? 'Contoh: Karier' : 'e.g. Careers')
                            ->validationMessages([
                                'required' => 'Judul halaman (Indonesia) wajib diisi.',
                                'max' => 'Judul halaman maksimal 160 huruf.',
                            ])),

                        // Penanda apakah slug masih ikut judul atau sudah diketik manual.
                        Hidden::make('slug_auto')->default(true),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('slug')
                                    ->label('Slug (alamat halaman)')
                                    ->maxLength(160)
                                    ->disabled(fn (?Page $record): bool => $record?->isFixed() ?? false)
                                    ->helperText(fn (?Page $record): string => $record?->isFixed()
                                        ? 'Halaman bawaan situs — alamatnya tetap '.$record->url().' dan tidak bisa dihapus.'
                                        : 'Alamat halaman: /halaman/slug-ini. Otomatis dari judul Indonesia dan dijamin unik; boleh diedit.')
                                    ->rule('regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                                    ->unique(ignoreRecord: true)
                                    ->validationMessages([
                                        'regex' => 'Slug hanya boleh huruf kecil, angka, dan tanda hubung (contoh: karier).',
                                        'unique' => 'Slug ini sudah dipakai halaman lain. Gunakan slug berbeda.',
                                    ]),

                                Toggle::make('is_published')
                                    ->label('Terbitkan halaman')
                                    ->default(false)
                                    ->helperText('Matikan untuk menyembunyikan halaman dari pengunjung (alamatnya menjadi 404).'),
                            ]),
                    ]),

                Section::make('Tampilkan di menu navigasi')
                    ->description('Centang supaya halaman ini muncul di menu atas (header) atau footer website. Halaman baru belum tampil di menu sebelum salah satu dicentang.')
                    ->visible(fn (?Page $record): bool => ! ($record?->isFixed() ?? false))
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Toggle::make('menu_header')
                                    ->label('Menu header (navigasi atas)')
                                    ->default(true)
                                    ->helperText('Tampil di deretan menu atas, setelah menu yang sudah ada. Urutannya bisa diubah di menu Menu.'),

                                Toggle::make('menu_footer')
                                    ->label('Menu footer (tautan bawah)')
                                    ->default(false)
                                    ->helperText('Tampil di daftar tautan footer.'),
                            ]),
                    ]),

                Section::make('SEO (judul & deskripsi di mesin pencari)')
                    ->description('Opsional. Dipakai untuk judul tab browser dan hasil pencarian Google (SET-3).')
                    ->schema([
                        Bilingual::tabs('meta_title', fn (string $locale): TextInput => TextInput::make("meta_title.{$locale}")
                            ->label('Meta title')
                            ->maxLength(190)
                            ->placeholder($locale === 'id' ? 'Contoh: Karier • PT. Octa Tirta Investment' : 'e.g. Careers • PT. Octa Tirta Investment')
                            ->helperText($locale === 'id' ? 'Kalau dikosongkan, dipakai: Judul halaman • Nama perusahaan.' : null)
                            ->validationMessages(['max' => 'Meta title maksimal 190 huruf.'])),

                        Bilingual::tabs('meta_description', fn (string $locale): Textarea => Textarea::make("meta_description.{$locale}")
                            ->label('Meta description')
                            ->rows(2)
                            ->maxLength(320)
                            ->helperText($locale === 'id' ? 'Saran panjang 150–160 huruf supaya tidak terpotong di hasil pencarian.' : null)
                            ->validationMessages(['max' => 'Meta description maksimal 320 huruf.'])),
                    ]),
            ]);
    }

    protected static function slugUpdater(string $locale): Closure
    {
        return function (Set $set, Get $get, ?Page $record) use ($locale): void {
            if ($locale !== 'id' || ! $get('slug_auto')) {
                return;
            }

            $judul = trim((string) $get('title.id'));

            if ($judul === '') {
                return;
            }

            $set('slug', Page::uniqueSlug($judul, $record?->getKey()));
        };
    }

    /**
     * Pastikan slug terisi sebelum halaman disimpan (halaman buatan admin).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function siapkanSlug(array $data, ?Page $record): array
    {
        if ($record?->isFixed()) {
            unset($data['slug']);

            return $data;
        }

        if (blank($data['slug'] ?? null)) {
            $data['slug'] = Page::uniqueSlug((string) ($data['title']['id'] ?? ''), $record?->getKey());
        }

        return $data;
    }

    /**
     * Apakah halaman ini sedang tampil di menu pada lokasi tertentu.
     */
    public static function adaDiMenu(Page $page, string $location): bool
    {
        return MenuItem::query()
            ->where('page_id', $page->getKey())
            ->where('location', $location)
            ->where('is_visible', true)
            ->exists();
    }

    /**
     * Simpan pilihan menu header/footer sebuah halaman:
     * centang aktif -> buat item menu (atau tampilkan lagi yang pernah ada),
     * centang mati -> sembunyikan item menu (tidak dihapus supaya urutannya tetap).
     */
    public static function simpanMenu(Page $page, bool $header, bool $footer): void
    {
        if ($page->isFixed()) {
            return;
        }

        foreach ([MenuItem::LOCATION_HEADER => $header, MenuItem::LOCATION_FOOTER => $footer] as $location => $aktif) {
            $menu = MenuItem::withTrashed()
                ->where('page_id', $page->getKey())
                ->where('location', $location)
                ->orderBy('id')
                ->first();

            if ($aktif) {
                if ($menu === null) {
                    MenuItem::create([
                        'location' => $location,
                        'page_id' => $page->getKey(),
                        'label' => [
                            'id' => $page->t('title') ?: $page->slug,
                            'en' => $page->t('title', 'en') ?: null,
                        ],
                        'is_visible' => true,
                    ]);

                    continue;
                }

                if ($menu->trashed()) {
                    $menu->restore();
                }

                if (! $menu->is_visible) {
                    $menu->update(['is_visible' => true]);
                }

                continue;
            }

            if ($menu !== null && ! $menu->trashed() && $menu->is_visible) {
                $menu->update(['is_visible' => false]);
            }
        }
    }
}
