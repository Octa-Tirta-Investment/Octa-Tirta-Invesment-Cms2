<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\Support\Bilingual;
use App\Filament\Support\ImageUpload;
use App\Models\Page;
use App\Models\PageSection;
use App\Support\Media;
use App\Support\Urls;
use Closure;
use Filament\Forms\Components\FileUpload;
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
use Filament\Schemas\Schema;

/**
 * Form satu bagian (blok) halaman (Tahap 6B / PG-1, PG-2, PG-3).
 *
 * Isian yang ditampilkan disusun ulang sesuai jenis blok yang dipilih
 * (grid "dynamicFields"), sehingga jenis blok berbeda tidak saling menimpa
 * data — mis. kolom body blok hero (satu teks) tidak bercampur dengan body
 * blok teks (daftar paragraf).
 */
class SectionForm
{
    public static function configure(Schema $schema, Page $page): Schema
    {
        $jenis = collect(PageSection::allowedTypes($page->key))
            ->mapWithKeys(fn (string $tipe): array => [$tipe => PageSection::TYPE_LABELS[$tipe]])
            ->all();

        $tersedia = PageSection::availableTypes($page);

        return $schema
            ->columns(1)
            ->components([
                Grid::make(2)
                    ->schema([
                        Select::make('type')
                            ->label('Jenis blok')
                            ->options($jenis)
                            ->default(fn (): ?string => $tersedia[0] ?? null)
                            ->required()
                            ->native(false)
                            ->selectablePlaceholder(false)
                            ->live()
                            ->disabled(fn (?PageSection $record): bool => $record !== null)
                            ->disableOptionWhen(fn (string $value, ?PageSection $record): bool => in_array($value, self::jenisTerpakai($page, $record), true))
                            ->rule(fn (?PageSection $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($page, $record): void {
                                if (in_array((string) $value, self::jenisTerpakai($page, $record), true)) {
                                    $label = PageSection::TYPE_LABELS[(string) $value] ?? (string) $value;
                                    $fail("Bagian \"{$label}\" sudah ada di halaman ini. Ubah bagian yang sudah ada agar perubahan pasti tampil di website.");
                                }
                            })
                            ->helperText(fn (?PageSection $record): string => match (true) {
                                $record !== null => 'Jenis blok tidak bisa diubah. Buat bagian baru bila ingin jenis lain.',
                                $tersedia === [] => 'Semua jenis bagian untuk halaman ini sudah ada. Ubah bagian yang tersedia di tabel di bawah.',
                                default => 'Isian di bawah menyesuaikan jenis blok yang dipilih.',
                            })
                            ->afterStateUpdated(fn (Select $component) => self::schemaAnak($component, 'dynamicFields')?->fill())
                            ->validationMessages(['required' => 'Jenis blok wajib dipilih.']),

                        Toggle::make('is_visible')
                            ->label('Tampilkan bagian')
                            ->default(true)
                            ->helperText('Matikan untuk menyembunyikan bagian ini tanpa menghapus.'),
                    ]),

                Grid::make(1)
                    ->key('dynamicFields', isInheritable: false)
                    ->schema(fn (Get $get): array => self::bagian((string) $get('type'))),
            ]);
    }

    /**
     * Jenis blok tunggal yang sudah dipakai halaman ini (selain bagian yang
     * sedang diedit), sehingga tidak boleh dipilih lagi.
     *
     * @return array<int, string>
     */
    public static function jenisTerpakai(Page $page, ?PageSection $record): array
    {
        $tunggal = PageSection::singletonTypes($page->key);

        if ($tunggal === []) {
            return [];
        }

        return PageSection::query()
            ->where('page_id', $page->id)
            ->whereIn('type', $tunggal)
            ->when($record !== null, fn ($query) => $query->whereKeyNot($record->getKey()))
            ->pluck('type')
            ->all();
    }

    /**
     * Komponen isian untuk satu jenis blok.
     *
     * @return array<int, Component>
     */
    protected static function bagian(string $tipe): array
    {
        return match ($tipe) {
            PageSection::TYPE_HERO => self::bagianHero(),
            PageSection::TYPE_RICH_TEXT, PageSection::TYPE_TEXT_IMAGE => self::bagianTeks($tipe),
            PageSection::TYPE_FOUNDER_CARDS => self::bagianFounder(),
            PageSection::TYPE_CONTACT_CARDS => self::bagianKontak(),
            PageSection::TYPE_CERTIFIED_PEOPLE,
            PageSection::TYPE_PARTNERS,
            PageSection::TYPE_PEOPLE_LIST,
            PageSection::TYPE_SERVICE_LIST,
            PageSection::TYPE_PORTFOLIO_LIST,
            PageSection::TYPE_POST_LIST => self::bagianSederhana($tipe),
            default => [],
        };
    }

    // ==================== HERO ====================

    /**
     * @return array<int, Component>
     */
    protected static function bagianHero(): array
    {
        return [
            Section::make('Teks hero')
                ->schema([
                    self::teksKecil(),
                    Bilingual::tabs('heading', fn (string $locale): Textarea => Textarea::make("heading.{$locale}")
                        ->label('Judul besar')
                        ->rows(2)
                        ->required($locale === 'id')
                        ->maxLength(220)
                        ->placeholder($locale === 'id' ? 'Contoh: Cakrawala Masa Depan Solusi Air & Limbah Berkelanjutan' : 'e.g. The Future of Sustainable Water Solutions')
                        ->validationMessages([
                            'required' => 'Judul (Indonesia) wajib diisi.',
                            'max' => 'Judul maksimal 220 huruf.',
                        ])),
                    Bilingual::tabs('body', fn (string $locale): Textarea => Textarea::make("body.{$locale}")
                        ->label('Deskripsi')
                        ->rows(2)
                        ->maxLength(400)
                        ->validationMessages(['max' => 'Deskripsi maksimal 400 huruf.'])),
                ]),

            Section::make('Slide latar (gambar atau video)')
                ->description('Slide pertama yang tampil lebih dulu. Untuk mengganti, unggah gambar baru; gambar lama otomatis terganti.')
                ->schema([
                    Repeater::make('data.slides')
                        ->label('Slide')
                        ->addActionLabel('Tambah slide')
                        ->itemLabel(fn (array $state): string => ($state['type'] ?? 'image') === 'video' ? 'Slide video' : 'Slide gambar')
                        ->schema([
                            Select::make('type')
                                ->label('Jenis slide')
                                ->options(['image' => 'Gambar', 'video' => 'Video (MP4)'])
                                ->default('image')
                                ->required()
                                ->native(false)
                                ->live()
                                ->afterStateUpdated(fn (Select $component) => self::schemaAnak($component, 'mediaSlide')?->fill()),

                            Grid::make(1)
                                ->key('mediaSlide', isInheritable: false)
                                ->schema(fn (Get $get): array => ($get('type') ?? 'image') === 'video'
                                    ? [
                                        FileUpload::make('media')
                                            ->label('Video slide (MP4)')
                                            ->acceptedFileTypes(['video/mp4', 'video/x-m4v'])
                                            ->disk(Media::diskName())
                                            ->directory('hero-video')
                                            ->maxSize(20480)
                                            ->required()
                                            ->helperText('Video MP4, maksimal 20 MB. Diputar otomatis tanpa suara dan berulang. Disarankan 1920 × 1080 px.')
                                            ->validationMessages([
                                                'required' => 'Video slide wajib diunggah.',
                                                'mimetypes' => 'Video harus berformat MP4.',
                                                'max' => 'Ukuran video maksimal 20 MB.',
                                                'file' => 'Berkas harus berupa video.',
                                                'uploaded' => 'Video gagal diunggah. Coba lagi atau kecilkan ukurannya.',
                                            ]),
                                    ]
                                    : [
                                        ImageUpload::plain('media', 'Gambar slide', 'hero')
                                            ->required()
                                            ->helperText(ImageUpload::petunjuk('Disarankan 1920 × 1080 px (16:9).')),
                                    ]),
                        ])
                        ->minItems(1)
                        ->validationMessages(['min' => 'Minimal satu slide latar.']),
                ]),

            Section::make('Tombol hero')
                ->schema([
                    Repeater::make('data.buttons')
                        ->label('Tombol')
                        ->addActionLabel('Tambah tombol')
                        ->itemLabel(fn (array $state): string => (string) (($state['label']['id'] ?? null) ?: 'Tombol'))
                        ->schema([
                            Bilingual::tabs('label', fn (string $locale): TextInput => TextInput::make("label.{$locale}")
                                ->label('Teks tombol')
                                ->required($locale === 'id')
                                ->maxLength(60)
                                ->validationMessages([
                                    'required' => 'Teks tombol (Indonesia) wajib diisi.',
                                    'max' => 'Teks tombol maksimal 60 huruf.',
                                ])),

                            Grid::make(2)
                                ->schema([
                                    TextInput::make('url')
                                        ->label('Tautan')
                                        ->required()
                                        ->maxLength(255)
                                        ->helperText('Alamat halaman (/layanan), URL luar (https://...), atau alamat .html lama (layanan.html).')
                                        ->rule(static fn (): Closure => self::aturanTautan())
                                        ->validationMessages(['required' => 'Tautan tombol wajib diisi.']),

                                    Select::make('style')
                                        ->label('Gaya tombol')
                                        ->options(['primary' => 'Isi putih', 'outline' => 'Garis putih'])
                                        ->default('primary')
                                        ->required()
                                        ->native(false),
                                ]),
                        ]),
                ]),
        ];
    }

    // ==================== RICH_TEXT & TEXT_IMAGE ====================

    /**
     * @return array<int, Component>
     */
    protected static function bagianTeks(string $tipe): array
    {
        $bagian = [
            Section::make('Teks')
                ->schema([
                    self::teksKecil(),
                    Bilingual::tabs('heading', fn (string $locale): TextInput => TextInput::make("heading.{$locale}")
                        ->label('Judul')
                        ->required($locale === 'id')
                        ->maxLength(200)
                        ->validationMessages([
                            'required' => 'Judul (Indonesia) wajib diisi.',
                            'max' => 'Judul maksimal 200 huruf.',
                        ])),
                    self::paragrafRepeater(),
                ]),
        ];

        if ($tipe === PageSection::TYPE_RICH_TEXT) {
            $bagian[] = Section::make('Ikon kartu (khusus Tentang Kami)')
                ->schema([
                    Select::make('data.icon')
                        ->label('Ikon kartu')
                        ->options(PageSection::ICONS)
                        ->placeholder('— Tanpa ikon (teks biasa) —')
                        ->nullable()
                        ->native(false)
                        ->helperText('Opsional. Di halaman Tentang Kami, bagian setelah yang pertama tampil sebagai kartu berikon.'),
                ]);
        }

        if ($tipe === PageSection::TYPE_TEXT_IMAGE) {
            $bagian[] = Section::make('Gambar')
                ->schema([
                    Grid::make(2)
                        ->schema([
                            ImageUpload::plain('media_path', 'Gambar', 'pages')
                                ->helperText(ImageUpload::petunjuk('Disarankan lebar 1200 px. Untuk mengganti, unggah gambar baru; gambar lama otomatis terganti.')),

                            Select::make('data.image_position')
                                ->label('Posisi gambar')
                                ->options(['kiri' => 'Di kiri teks', 'kanan' => 'Di kanan teks'])
                                ->default('kiri')
                                ->required()
                                ->native(false),
                        ]),
                ]);

            $bagian[] = Section::make('Tombol (opsional)')
                ->schema([
                    Bilingual::tabs('data.button.label', fn (string $locale): TextInput => TextInput::make("data.button.label.{$locale}")
                        ->label('Teks tombol')
                        ->maxLength(60), 'terjemahan-tombol-halaman'),

                    Grid::make(2)
                        ->schema([
                            TextInput::make('data.button.url')
                                ->label('Tautan tombol')
                                ->maxLength(255)
                                ->helperText('Kosongkan bila tidak memakai tombol.')
                                ->rule(static fn (): Closure => self::aturanTautan()),

                            Select::make('data.button.style')
                                ->label('Gaya tombol')
                                ->options(['primary' => 'Isi hijau', 'outline' => 'Garis hijau'])
                                ->default('primary')
                                ->native(false),
                        ]),
                ]);
        }

        return $bagian;
    }

    // ==================== BLOK TEKS SEDERHANA ====================

    /**
     * @return array<int, Component>
     */
    protected static function bagianSederhana(string $tipe): array
    {
        $denganDeskripsi = in_array($tipe, [PageSection::TYPE_PARTNERS, PageSection::TYPE_SERVICE_LIST], true);

        $isian = [
            self::teksKecil(),
            Bilingual::tabs('heading', fn (string $locale): TextInput => TextInput::make("heading.{$locale}")
                ->label('Judul')
                ->required($locale === 'id')
                ->maxLength(200)
                ->validationMessages([
                    'required' => 'Judul (Indonesia) wajib diisi.',
                    'max' => 'Judul maksimal 200 huruf.',
                ])),
        ];

        if ($denganDeskripsi) {
            $isian[] = Bilingual::tabs('body', fn (string $locale): Textarea => Textarea::make("body.{$locale}")
                ->label('Deskripsi singkat')
                ->rows(2)
                ->maxLength(400));
        }

        if ($tipe === PageSection::TYPE_PEOPLE_LIST) {
            // Data grup (management/expert) tidak diubah dari sini, tapi harus ikut tersimpan.
            $isian[] = Hidden::make('data.group');
        }

        if ($tipe === PageSection::TYPE_CERTIFIED_PEOPLE) {
            $isian[] = Select::make('data.cert_layout')
                ->label('Tampilan sertifikat')
                ->options([
                    'gabung' => 'Digabung — 2 sertifikat sekategori per kartu (seperti semula)',
                    'satu' => 'Satu kartu untuk satu sertifikat',
                ])
                ->default('gabung')
                ->native(false)
                ->selectablePlaceholder(false)
                ->helperText('Sertifikat dengan kategori sama ditampilkan berpasangan di satu kartu. Pilih "Satu kartu" bila ingin tiap sertifikat tampil sendiri.');
        }

        return [
            Section::make('Teks bagian')->schema($isian),
        ];
    }

    // ==================== KARTU CO-FOUNDER ====================

    /**
     * @return array<int, Component>
     */
    protected static function bagianFounder(): array
    {
        return [
            Section::make('Kartu Co-Founder')
                ->schema([
                    Repeater::make('data.items')
                        ->label('Orang')
                        ->addActionLabel('Tambah orang')
                        ->itemLabel(fn (array $state): string => (string) (($state['name'] ?? null) ?: 'Orang'))
                        ->schema([
                            Grid::make(2)
                                ->schema([
                                    TextInput::make('name')
                                        ->label('Nama')
                                        ->required()
                                        ->maxLength(120)
                                        ->validationMessages(['required' => 'Nama wajib diisi.']),

                                    ImageUpload::plain('media', 'Foto', 'founder')
                                        ->helperText(ImageUpload::petunjuk('Untuk mengganti, unggah gambar baru; gambar lama otomatis terganti.')),
                                ]),

                            Bilingual::tabs('position', fn (string $locale): TextInput => TextInput::make("position.{$locale}")
                                ->label('Jabatan')
                                ->maxLength(80), 'terjemahan-jabatan'),

                            Repeater::make('paragraphs')
                                ->label('Paragraf')
                                ->addActionLabel('Tambah paragraf')
                                ->schema([
                                    self::paragrafItem('paragraf-freelance'),
                                ]),
                        ]),
                ]),
        ];
    }

    // ==================== KARTU KONTAK ====================

    /**
     * @return array<int, Component>
     */
    protected static function bagianKontak(): array
    {
        return [
            Section::make('Judul & deskripsi halaman')
                ->schema([
                    Bilingual::tabs('heading', fn (string $locale): TextInput => TextInput::make("heading.{$locale}")
                        ->label('Judul halaman')
                        ->required($locale === 'id')
                        ->maxLength(120)
                        ->validationMessages(['required' => 'Judul (Indonesia) wajib diisi.'])),

                    Bilingual::tabs('body', fn (string $locale): Textarea => Textarea::make("body.{$locale}")
                        ->label('Deskripsi singkat di bawah judul')
                        ->rows(2)
                        ->maxLength(300)),
                ]),

            Section::make('Kartu kontak')
                ->description('Tautan YouTube, WhatsApp, dan Email selalu diambil dari menu Umum & Kontak.')
                ->schema([
                    Repeater::make('data.cards')
                        ->label('Kartu')
                        ->addActionLabel('Tambah kartu')
                        ->itemLabel(fn (array $state): string => (string) (($state['title']['id'] ?? null) ?: 'Kartu'))
                        ->schema([
                            Hidden::make('url'),

                            Select::make('icon')
                                ->label('Ikon & jenis')
                                ->options(['youtube' => 'YouTube', 'whatsapp' => 'WhatsApp', 'email' => 'Email'])
                                ->required()
                                ->native(false),

                            Bilingual::tabs('title', fn (string $locale): TextInput => TextInput::make("title.{$locale}")
                                ->label('Judul kartu')
                                ->maxLength(40), 'terjemahan-judul-kartu'),

                            Bilingual::tabs('text', fn (string $locale): TextInput => TextInput::make("text.{$locale}")
                                ->label('Teks kecil')
                                ->maxLength(80)
                                ->helperText($locale === 'id' ? 'Untuk WhatsApp & Email teks ini diganti otomatis dengan telepon/email dari Pengaturan.' : null),
                                'terjemahan-teks-kartu'),

                            Bilingual::tabs('button', fn (string $locale): TextInput => TextInput::make("button.{$locale}")
                                ->label('Teks tombol')
                                ->maxLength(40), 'terjemahan-tombol-kartu'),
                        ])
                        ->maxItems(3)
                        ->validationMessages(['max' => 'Maksimal tiga kartu kontak.']),
                ]),
        ];
    }

    // ==================== BANTUAN ====================

    /**
     * Cari schema anak ber-key tertentu dari sebuah komponen Select
     * (mis. grid isian yang berubah mengikuti pilihan jenis blok/slide).
     * Pencarian naik ke container induk karena Select berada di dalam grid lain.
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
     * Teks kecil di atas judul (eyebrow) — satu tab ID, satu tab EN.
     */
    protected static function teksKecil(): Tabs
    {
        return Bilingual::tabs('eyebrow', fn (string $locale): TextInput => TextInput::make("eyebrow.{$locale}")
            ->label('Teks kecil di atas judul (opsional)')
            ->maxLength(120)
            ->placeholder($locale === 'id' ? 'Contoh: TENTANG KAMI' : 'e.g. ABOUT US'));
    }

    /**
     * Daftar paragraf dwibahasa untuk blok teks / teks+gambar (kolom body).
     */
    protected static function paragrafRepeater(): Repeater
    {
        return Repeater::make('body')
            ->label('Paragraf')
            ->addActionLabel('Tambah paragraf')
            ->schema([
                self::paragrafItem('paragraf-teks'),
            ])
            ->minItems(1)
            ->validationMessages(['min' => 'Minimal satu paragraf.']);
    }

    /**
     * Satu paragraf: tab Indonesia + tab English (kunci state `id` dan `en`).
     */
    protected static function paragrafItem(string $nama): Tabs
    {
        return Tabs::make($nama)
            ->tabs([
                Tab::make('Indonesia')
                    ->schema([
                        Textarea::make('id')
                            ->label('Paragraf (Indonesia)')
                            ->rows(3)
                            ->required()
                            ->validationMessages(['required' => 'Paragraf (Indonesia) wajib diisi.']),
                    ]),
                Tab::make('English')
                    ->schema([
                        Textarea::make('en')
                            ->label('Paragraph (English)')
                            ->rows(3),
                    ]),
            ]);
    }

    /**
     * Tautan boleh berupa alamat halaman, URL luar, mailto/tel, #, atau alamat .html lama.
     */
    protected static function aturanTautan(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            $url = trim((string) $value);

            if ($url === '') {
                return;
            }

            $htmlLama = isset(Urls::REDIRECTS[strtolower(basename((string) parse_url($url, PHP_URL_PATH)))]);

            if (! preg_match('~^(https?://|mailto:|tel:|/|#)~i', $url) && ! $htmlLama) {
                $fail('Tautan harus diawali http://, https://, mailto:, tel:, /, atau # (atau nama berkas .html lama).');
            }
        };
    }
}
