<?php

namespace App\Filament\Resources\Portfolios\Schemas;

use App\Filament\Support\Bilingual;
use App\Filament\Support\ImageUpload;
use App\Models\Portfolio;
use Closure;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class PortfolioForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi proyek')
                    ->schema([
                        Bilingual::tabs('title', fn (string $locale): TextInput => TextInput::make("title.{$locale}")
                            ->label('Judul proyek')
                            ->required($locale === 'id')
                            ->maxLength(160)
                            ->live(onBlur: true)
                            ->afterStateUpdated(self::slugUpdater($locale))
                            ->placeholder($locale === 'id' ? 'Contoh: Instalasi SWRO' : 'e.g. SWRO Installation')
                            ->validationMessages([
                                'required' => 'Judul (Indonesia) wajib diisi.',
                                'max' => 'Judul maksimal 160 huruf.',
                            ])),

                        Hidden::make('slug_auto')->default(true),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('slug')
                                    ->label('Slug (alamat detail)')
                                    ->maxLength(160)
                                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set): void {
                                        $set('slug_auto', false);
                                    })
                                    ->unique(ignoreRecord: true)
                                    ->helperText('Alamat detail: /portofolio/slug-ini. Otomatis dari judul Indonesia dan dijamin unik. Setelah proyek terbit, slug tidak berubah sendiri walau judul diubah — masih boleh diganti manual.')
                                    ->validationMessages([
                                        'max' => 'Slug maksimal 160 huruf.',
                                        'unique' => 'Slug ini sudah dipakai proyek lain. Ganti dengan yang lain.',
                                        'regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
                                    ]),

                                Bilingual::tabs('category', fn (string $locale): TextInput => TextInput::make("category.{$locale}")
                                    ->label('Kategori')
                                    ->required($locale === 'id')
                                    ->maxLength(80)
                                    ->placeholder($locale === 'id' ? 'Contoh: MESIN' : 'e.g. MACHINE')
                                    ->validationMessages([
                                        'required' => 'Kategori (Indonesia) wajib diisi.',
                                        'max' => 'Kategori maksimal 80 huruf.',
                                    ])),
                            ]),

                        Bilingual::tabs('summary', fn (string $locale): Textarea => Textarea::make("summary.{$locale}")
                            ->label('Ringkasan / deskripsi proyek')
                            ->rows(4)
                            ->required($locale === 'id')
                            ->maxLength(1200)
                            ->validationMessages([
                                'required' => 'Ringkasan (Indonesia) wajib diisi.',
                                'max' => 'Ringkasan maksimal 1200 huruf.',
                            ])),

                        Grid::make(4)
                            ->schema([
                                TextInput::make('client')
                                    ->label('Klien (opsional)')
                                    ->maxLength(150)
                                    ->validationMessages(['max' => 'Nama klien maksimal 150 huruf.']),

                                TextInput::make('location')
                                    ->label('Lokasi (opsional)')
                                    ->maxLength(150)
                                    ->validationMessages(['max' => 'Lokasi maksimal 150 huruf.']),

                                TextInput::make('capacity')
                                    ->label('Kapasitas (opsional)')
                                    ->maxLength(150)
                                    ->placeholder('Contoh: 100 m³/jam')
                                    ->validationMessages(['max' => 'Kapasitas maksimal 150 huruf.']),

                                TextInput::make('year')
                                    ->label('Tahun (opsional)')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1900)
                                    ->maxValue(2100)
                                    ->validationMessages([
                                        'integer' => 'Tahun harus berupa angka.',
                                        'min' => 'Tahun tidak valid.',
                                        'max' => 'Tahun tidak valid.',
                                    ]),
                            ]),

                        Grid::make(2)
                            ->schema([
                                ImageUpload::plain('cover_path', 'Gambar sampul', 'portfolios')
                                    ->helperText('JPG, PNG, atau WebP, maksimal 50 MB. Disarankan 1200 × 675 px. Tampil paling atas pada proyek di halaman Portofolio dan halaman detail. Untuk mengganti, klik Hapus pada gambar lama lalu unggah yang baru.'),

                                Grid::make(1)
                                    ->schema([
                                        Select::make('status')
                                            ->label('Status')
                                            ->options(Portfolio::STATUS_LABELS)
                                            ->default(Portfolio::STATUS_DRAFT)
                                            ->required()
                                            ->selectablePlaceholder(false)
                                            ->native(false)
                                            ->helperText('Hanya proyek berstatus Terbit yang tampil di website dan bisa dibuka lewat detail.')
                                            ->validationMessages(['required' => 'Status wajib dipilih.']),

                                        Toggle::make('is_featured')
                                            ->label('Proyek unggulan')
                                            ->default(false)
                                            ->helperText('Penanda untuk pengelolaan konten (opsional).'),
                                    ]),
                            ]),
                    ]),

                Section::make('Blok konten')
                    ->description('Susun isi halaman proyek dari atas ke bawah: teks, daftar poin, langkah proses, tabel perbandingan, dan gambar. Urutan blok bisa digeser. Galeri foto diatur terpisah di bagian "Galeri" setelah proyek disimpan.')
                    ->schema([
                        Repeater::make('blocks')
                            ->label('Blok')
                            ->defaultItems(0)
                            ->addActionLabel('Tambah blok')
                            ->reorderable()
                            ->itemLabel(fn (array $state): string => (Portfolio::BLOCK_TYPES[$state['type'] ?? ''] ?? 'Blok')
                                .(filled($state['heading']['id'] ?? null) ? ' — '.$state['heading']['id'] : ''))
                            ->schema([
                                Select::make('type')
                                    ->label('Jenis blok')
                                    ->options(Portfolio::BLOCK_TYPES)
                                    ->default(Portfolio::BLOCK_RICH_TEXT)
                                    ->required()
                                    ->selectablePlaceholder(false)
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(fn (Select $component) => self::schemaAnak($component, 'blockFields')?->fill())
                                    ->validationMessages(['required' => 'Jenis blok wajib dipilih.']),

                                Grid::make(1)
                                    ->key('blockFields', isInheritable: false)
                                    ->schema(fn (Get $get): array => self::isianBlok((string) $get('type'))),
                            ]),
                    ]),
            ]);
    }

    /**
     * Isian satu blok sesuai jenisnya.
     *
     * @return array<int, Component>
     */
    protected static function isianBlok(string $tipe): array
    {
        return match ($tipe) {
            Portfolio::BLOCK_RICH_TEXT => [
                self::judulBlok(),
                Bilingual::tabs('body', fn (string $locale): Textarea => Textarea::make("body.{$locale}")
                    ->label('Isi teks')
                    ->rows(4)
                    ->required($locale === 'id')
                    ->maxLength(2000)
                    ->validationMessages([
                        'required' => 'Isi teks (Indonesia) wajib diisi.',
                        'max' => 'Isi teks maksimal 2000 huruf.',
                    ]), 'terjemahan-blok-body'),
            ],

            Portfolio::BLOCK_BULLET_LIST => [
                self::judulBlok(),
                Repeater::make('items')
                    ->label('Poin')
                    ->addActionLabel('Tambah poin')
                    ->reorderable()
                    ->minItems(1)
                    ->schema([self::barisDwibahasa('Teks poin')])
                    ->itemLabel(fn (array $state): string => (string) (($state['id'] ?? null) ?: 'Poin'))
                    ->validationMessages(['min' => 'Minimal satu poin.']),
            ],

            Portfolio::BLOCK_PROCESS_STEPS => [
                self::judulBlok(),
                Repeater::make('items')
                    ->label('Langkah proses')
                    ->addActionLabel('Tambah langkah')
                    ->reorderable()
                    ->minItems(1)
                    ->schema([self::barisDwibahasa('Nama langkah')])
                    ->itemLabel(fn (array $state): string => (string) (($state['id'] ?? null) ?: 'Langkah'))
                    ->validationMessages(['min' => 'Minimal satu langkah proses.']),
                Bilingual::tabs('note', fn (string $locale): Textarea => Textarea::make("note.{$locale}")
                    ->label('Catatan di bawah langkah (opsional)')
                    ->rows(2)
                    ->maxLength(500)
                    ->validationMessages(['max' => 'Catatan maksimal 500 huruf.']), 'terjemahan-blok-note'),
            ],

            Portfolio::BLOCK_COMPARISON_TABLE => [
                self::judulBlok(),
                Bilingual::tabs('aspect_label', fn (string $locale): TextInput => TextInput::make("aspect_label.{$locale}")
                    ->label('Judul kolom aspek')
                    ->default($locale === 'id' ? 'Aspek Teknologi' : 'Technology Aspect')
                    ->maxLength(80)
                    ->validationMessages(['max' => 'Judul kolom aspek maksimal 80 huruf.']), 'terjemahan-blok-aspek'),
                Grid::make(2)
                    ->schema([
                        TextInput::make('col_1')
                            ->label('Judul kolom 1')
                            ->default('SWRO')
                            ->required()
                            ->maxLength(60)
                            ->validationMessages(['required' => 'Judul kolom 1 wajib diisi.', 'max' => 'Judul kolom maksimal 60 huruf.']),

                        TextInput::make('col_2')
                            ->label('Judul kolom 2')
                            ->default('BWRO')
                            ->required()
                            ->maxLength(60)
                            ->validationMessages(['required' => 'Judul kolom 2 wajib diisi.', 'max' => 'Judul kolom maksimal 60 huruf.']),
                    ]),
                Repeater::make('groups')
                    ->label('Grup baris')
                    ->addActionLabel('Tambah grup')
                    ->reorderable()
                    ->minItems(1)
                    ->schema([
                        Bilingual::tabs('title', fn (string $locale): TextInput => TextInput::make("title.{$locale}")
                            ->label('Judul grup')
                            ->required($locale === 'id')
                            ->maxLength(160)
                            ->validationMessages([
                                'required' => 'Judul grup (Indonesia) wajib diisi.',
                                'max' => 'Judul grup maksimal 160 huruf.',
                            ]), 'terjemahan-grup'),

                        Repeater::make('rows')
                            ->label('Baris')
                            ->addActionLabel('Tambah baris')
                            ->reorderable()
                            ->minItems(1)
                            ->schema([
                                Bilingual::tabs('label', fn (string $locale): TextInput => TextInput::make("label.{$locale}")
                                    ->label('Label baris (aspek)')
                                    ->required($locale === 'id')
                                    ->maxLength(160)
                                    ->validationMessages([
                                        'required' => 'Label baris (Indonesia) wajib diisi.',
                                        'max' => 'Label baris maksimal 160 huruf.',
                                    ]), 'terjemahan-baris'),

                                Bilingual::tabs('value_1', fn (string $locale): TextInput => TextInput::make("value_1.{$locale}")
                                    ->label('Nilai kolom 1')
                                    ->maxLength(200)
                                    ->validationMessages(['max' => 'Nilai maksimal 200 huruf.']), 'terjemahan-nilai-1'),

                                Bilingual::tabs('value_2', fn (string $locale): TextInput => TextInput::make("value_2.{$locale}")
                                    ->label('Nilai kolom 2')
                                    ->maxLength(200)
                                    ->validationMessages(['max' => 'Nilai maksimal 200 huruf.']), 'terjemahan-nilai-2'),
                            ])
                            ->itemLabel(fn (array $state): string => (string) (($state['label']['id'] ?? null) ?: 'Baris'))
                            ->validationMessages(['min' => 'Minimal satu baris di grup ini.']),
                    ])
                    ->itemLabel(fn (array $state): string => (string) (($state['title']['id'] ?? null) ?: 'Grup'))
                    ->validationMessages(['min' => 'Minimal satu grup baris.']),
            ],

            Portfolio::BLOCK_IMAGE => [
                ImageUpload::plain('media', 'Gambar blok', 'portfolios')
                    ->required()
                    ->helperText('JPG, PNG, atau WebP, maksimal 50 MB. Disarankan lebar 1200 px. Untuk mengganti berkas lama, klik × dulu lalu unggah yang baru.'),
            ],

            default => [],
        };
    }

    protected static function judulBlok(): Tabs
    {
        return Bilingual::tabs('heading', fn (string $locale): TextInput => TextInput::make("heading.{$locale}")
            ->label('Judul blok (opsional)')
            ->maxLength(160)
            ->placeholder($locale === 'id' ? 'Contoh: Prinsip Kerja' : 'e.g. Working Principle')
            ->validationMessages(['max' => 'Judul blok maksimal 160 huruf.']), 'terjemahan-blok-heading');
    }

    /**
     * Satu baris dwibahasa sederhana: state item {id, en}.
     */
    protected static function barisDwibahasa(string $label): Tabs
    {
        return Tabs::make('terjemahan-baris')
            ->tabs([
                Tab::make('Indonesia')->schema([
                    TextInput::make('id')
                        ->label($label.' (Indonesia)')
                        ->required()
                        ->maxLength(300)
                        ->validationMessages([
                            'required' => $label.' (Indonesia) wajib diisi.',
                            'max' => $label.' maksimal 300 huruf.',
                        ]),
                ]),
                Tab::make('English')->schema([
                    TextInput::make('en')
                        ->label($label.' (English)')
                        ->maxLength(300)
                        ->validationMessages(['max' => $label.' maksimal 300 huruf.']),
                ]),
            ]);
    }

    /**
     * Cari schema anak ber-key tertentu dari komponen Select (sama seperti form Bagian halaman).
     */
    protected static function schemaAnak(Select $component, string $kunci): ?Schema
    {
        $kontainer = $component->getContainer();

        while ($kontainer !== null) {
            $komponen = $kontainer->getComponent($kunci) ?? $kontainer->getComponent($kunci, isAbsoluteKey: true);

            if ($komponen !== null) {
                return $komponen->getChildSchema();
            }

            $kontainer = $kontainer->getParentComponent()?->getContainer();
        }

        return null;
    }

    /**
     * Ubah blok dari database (format dokumen) menjadi state form (kolom 2 tabel, value_1/value_2).
     *
     * @param  array<int, array<string, mixed>>|null  $blocks
     * @return array<int, array<string, mixed>>
     */
    public static function siapkanBlokUntukForm(?array $blocks): array
    {
        $hasil = [];

        foreach ($blocks ?? [] as $block) {
            if (! is_array($block)) {
                continue;
            }

            $tipe = (string) ($block['type'] ?? '');

            if ($tipe === Portfolio::BLOCK_COMPARISON_TABLE) {
                $columns = array_values($block['columns'] ?? []);
                $groups = [];

                foreach ($block['groups'] ?? [] as $group) {
                    $rows = [];

                    foreach ($group['rows'] ?? [] as $row) {
                        $values = array_values($row['values'] ?? []);
                        $rows[] = [
                            'label' => self::bilingual($row['label'] ?? ''),
                            'value_1' => self::bilingual($values[0] ?? ''),
                            'value_2' => self::bilingual($values[1] ?? ''),
                        ];
                    }

                    $groups[] = [
                        'title' => self::bilingual($group['title'] ?? ''),
                        'rows' => $rows,
                    ];
                }

                $hasil[] = [
                    'type' => $tipe,
                    'heading' => self::bilingual($block['heading'] ?? ''),
                    'aspect_label' => self::bilingual($block['aspect_label'] ?? ''),
                    'col_1' => (string) ($columns[0] ?? 'SWRO'),
                    'col_2' => (string) ($columns[1] ?? 'BWRO'),
                    'groups' => $groups,
                ];

                continue;
            }

            if (in_array($tipe, [Portfolio::BLOCK_BULLET_LIST, Portfolio::BLOCK_PROCESS_STEPS], true)) {
                $items = [];

                foreach ($block['items'] ?? [] as $item) {
                    $items[] = self::bilingual($item);
                }

                $hasil[] = [
                    'type' => $tipe,
                    'heading' => self::bilingual($block['heading'] ?? ''),
                    'note' => self::bilingual($block['note'] ?? ''),
                    'items' => $items,
                ];

                continue;
            }

            if ($tipe === Portfolio::BLOCK_RICH_TEXT) {
                $hasil[] = [
                    'type' => $tipe,
                    'heading' => self::bilingual($block['heading'] ?? ''),
                    'body' => self::bilingual($block['body'] ?? ''),
                ];

                continue;
            }

            if ($tipe === Portfolio::BLOCK_IMAGE) {
                $hasil[] = [
                    'type' => $tipe,
                    'media' => $block['media'] ?? null,
                ];
            }
        }

        return $hasil;
    }

    /**
     * Ubah state form kembali ke format blok database (docs/database.md §4).
     *
     * @param  array<int|string, mixed>|null  $blocks
     * @return array<int, array<string, mixed>>
     */
    public static function rapikanBlokUntukSimpan(?array $blocks): array
    {
        $hasil = [];

        foreach ($blocks ?? [] as $block) {
            if (! is_array($block)) {
                continue;
            }

            $tipe = (string) ($block['type'] ?? '');

            if ($tipe === Portfolio::BLOCK_COMPARISON_TABLE) {
                $groups = [];

                foreach ($block['groups'] ?? [] as $group) {
                    $rows = [];

                    foreach ($group['rows'] ?? [] as $row) {
                        $rows[] = [
                            'label' => self::bilingual($row['label'] ?? ''),
                            'values' => [
                                self::bilingual($row['value_1'] ?? ''),
                                self::bilingual($row['value_2'] ?? ''),
                            ],
                        ];
                    }

                    $groups[] = [
                        'title' => self::bilingual($group['title'] ?? ''),
                        'rows' => $rows,
                    ];
                }

                $hasil[] = [
                    'type' => $tipe,
                    'heading' => self::bilingual($block['heading'] ?? ''),
                    'aspect_label' => self::bilingual($block['aspect_label'] ?? ''),
                    'columns' => [
                        trim((string) ($block['col_1'] ?? '')) ?: 'SWRO',
                        trim((string) ($block['col_2'] ?? '')) ?: 'BWRO',
                    ],
                    'groups' => $groups,
                ];

                continue;
            }

            if (in_array($tipe, [Portfolio::BLOCK_BULLET_LIST, Portfolio::BLOCK_PROCESS_STEPS], true)) {
                $items = [];

                foreach ($block['items'] ?? [] as $item) {
                    $item = self::bilingual($item);

                    if ($item['id'] !== '' || $item['en'] !== '') {
                        $items[] = $item;
                    }
                }

                $bersih = [
                    'type' => $tipe,
                    'heading' => self::bilingual($block['heading'] ?? ''),
                    'items' => $items,
                ];

                if ($tipe === Portfolio::BLOCK_PROCESS_STEPS) {
                    $catatan = self::bilingual($block['note'] ?? '');

                    if ($catatan['id'] !== '' || $catatan['en'] !== '') {
                        $bersih['note'] = $catatan;
                    }
                }

                $hasil[] = $bersih;

                continue;
            }

            if ($tipe === Portfolio::BLOCK_RICH_TEXT) {
                $hasil[] = [
                    'type' => $tipe,
                    'heading' => self::bilingual($block['heading'] ?? ''),
                    'body' => self::bilingual($block['body'] ?? ''),
                ];

                continue;
            }

            if ($tipe === Portfolio::BLOCK_IMAGE) {
                $media = $block['media'] ?? null;

                if (is_array($media)) {
                    $media = reset($media) ?: null;
                }

                if (filled($media)) {
                    $hasil[] = [
                        'type' => $tipe,
                        'media' => $media,
                    ];
                }
            }
        }

        return $hasil;
    }

    /**
     * @return array{id: string, en: string}
     */
    protected static function bilingual(mixed $value): array
    {
        if (is_array($value)) {
            return [
                'id' => (string) ($value['id'] ?? $value['en'] ?? ''),
                'en' => (string) ($value['en'] ?? $value['id'] ?? ''),
            ];
        }

        return ['id' => (string) $value, 'en' => (string) $value];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function siapkanSlug(array $data, ?Portfolio $record): array
    {
        $judul = (string) ($data['title']['id'] ?? $data['title']['en'] ?? '');
        $slug = trim((string) ($data['slug'] ?? ''));
        $otomatis = (bool) ($data['slug_auto'] ?? false);

        $bolehIkutJudul = $record === null || $record->status !== Portfolio::STATUS_PUBLISHED;

        if ($slug === '' || ($otomatis && $bolehIkutJudul && $slug === $record?->slug)) {
            $data['slug'] = Portfolio::uniqueSlug($judul, $record?->getKey());
        }

        return $data;
    }

    /**
     * Slug ikut judul Indonesia selama masih otomatis dan proyek belum terbit.
     */
    protected static function slugUpdater(string $locale): Closure
    {
        return function (?string $state, Get $get, Set $set, ?Portfolio $record) use ($locale): void {
            if ($locale !== 'id' || ! $get('slug_auto')) {
                return;
            }

            if ($record !== null && $record->status === Portfolio::STATUS_PUBLISHED) {
                return;
            }

            if (blank($state)) {
                $set('slug', '');

                return;
            }

            $set('slug', Portfolio::uniqueSlug((string) $state, $record?->getKey()));
            $set('slug_auto', true);
        };
    }
}
