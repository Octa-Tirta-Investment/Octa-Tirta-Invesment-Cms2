<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Filament\Support\Bilingual;
use App\Filament\Support\ImageUpload;
use App\Models\Category;
use App\Models\Post;
use App\Support\Media;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Bilingual::tabs('title', function (string $locale): TextInput {
                    return TextInput::make("title.{$locale}")
                        ->label('Judul')
                        ->required($locale === 'id')
                        ->maxLength(180)
                        ->live(onBlur: true)
                        ->afterStateUpdated(self::slugUpdater($locale))
                        ->placeholder($locale === 'id'
                            ? 'Contoh: Manfaat Air Bersih bagi Kesehatan'
                            : 'e.g. The Benefits of Clean Water')
                        ->validationMessages([
                            'required' => 'Judul (Indonesia) wajib diisi.',
                            'max' => 'Judul maksimal 180 huruf.',
                        ]);
                }),

                // Penanda apakah slug masih ikut judul atau sudah diketik manual.
                Hidden::make('slug_auto')->default(true),

                Grid::make(2)
                    ->schema([
                        Select::make('type')
                            ->label('Tipe')
                            ->options(Post::TYPE_LABELS)
                            ->default(Post::TYPE_ARTIKEL)
                            ->required()
                            ->selectablePlaceholder(false)
                            ->native(false)
                            ->helperText('Artikel dan Blog tampil bersama di /blog, dibedakan lewat tab.')
                            ->validationMessages([
                                'required' => 'Tipe wajib dipilih.',
                            ]),

                        Select::make('category_id')
                            ->label('Kategori (opsional)')
                            ->relationship('category', 'slug')
                            ->getOptionLabelFromRecordUsing(fn (Category $record): string => $record->t('name') ?: $record->slug)
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                Bilingual::tabs('name', fn (string $locale) => TextInput::make("name.{$locale}")
                                    ->label('Nama kategori')
                                    ->required($locale === 'id')
                                    ->maxLength(80)
                                    ->validationMessages([
                                        'required' => 'Nama kategori (Indonesia) wajib diisi.',
                                        'max' => 'Nama kategori maksimal 80 huruf.',
                                    ])),
                            ])
                            ->createOptionModalHeading('Tambah kategori baru')
                            ->helperText('Boleh dikosongkan. Klik tombol + untuk membuat kategori baru.'),
                    ]),

                Grid::make(2)
                    ->schema([
                        TextInput::make('slug')
                            ->label('Slug (alamat)')
                            ->maxLength(180)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set): void {
                                $set('slug_auto', false);
                            })
                            ->unique(ignoreRecord: true)
                            ->helperText('Alamat tulisan: /blog/slug-ini. Otomatis dari judul Indonesia dan dijamin unik. Setelah tulisan terbit, slug tidak berubah sendiri walau judul diubah — masih boleh diganti manual.')
                            ->validationMessages([
                                'max' => 'Slug maksimal 180 huruf.',
                                'unique' => 'Slug ini sudah dipakai tulisan lain. Ganti dengan yang lain.',
                                'regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
                            ]),

                        TextInput::make('author_name')
                            ->label('Penulis (opsional)')
                            ->maxLength(150)
                            ->placeholder('Contoh: Tim Redaksi')
                            ->helperText('Kalau diisi, nama penulis tampil di kartu dan halaman detail tulisan.')
                            ->validationMessages([
                                'max' => 'Nama penulis maksimal 150 huruf.',
                            ]),
                    ]),

                Bilingual::tabs('excerpt', fn (string $locale) => Textarea::make("excerpt.{$locale}")
                    ->label('Ringkasan')
                    ->rows(3)
                    ->maxLength(300)
                    ->placeholder($locale === 'id' ? 'Ringkasan singkat yang tampil di kartu daftar blog.' : 'Short summary shown on the blog card.')
                    ->helperText($locale === 'id'
                        ? 'Tampil di kartu daftar tulisan dan jadi meta deskripsi kalau kolom SEO kosong. Kalau dibiarkan kosong, diambil otomatis dari awal isi tulisan.'
                        : null)
                    ->validationMessages([
                        'max' => 'Ringkasan maksimal 300 huruf.',
                    ])),

                Bilingual::tabs('content', fn (string $locale): RichEditor => self::editor($locale)),

                Grid::make(3)
                    ->schema([
                        ImageUpload::plain('cover_path', 'Gambar sampul', 'posts')
                            ->helperText(ImageUpload::petunjuk('Disarankan 1200 × 675 px (16:9). Tampil di kartu daftar blog dan di atas isi tulisan. Untuk mengganti, unggah gambar baru; gambar lama otomatis terganti.')),

                        Select::make('status')
                            ->label('Status')
                            ->options(Post::STATUS_LABELS)
                            ->default(Post::STATUS_DRAFT)
                            ->required()
                            ->selectablePlaceholder(false)
                            ->native(false)
                            ->helperText('Pilih Terbit untuk menayangkan. Untuk menjadwalkan, pilih Terbit lalu isi Tanggal terbit di masa depan.')
                            ->validationMessages([
                                'required' => 'Status wajib dipilih.',
                            ]),

                        DateTimePicker::make('published_at')
                            ->label('Tanggal terbit')
                            ->seconds(false)
                            ->helperText('Kosongkan saat Terbit untuk terbit sekarang. Isi waktu di masa depan supaya tulisan tampil otomatis saat waktunya tiba.')
                            ->validationMessages([
                                'date' => 'Tanggal terbit tidak valid.',
                            ]),
                    ]),

                Section::make('SEO (opsional)')
                    ->description('Dipakai mesin pencari (Google). Kosongkan kalau mau memakai judul dan ringkasan apa adanya.')
                    ->collapsed()
                    ->schema([
                        Bilingual::tabs('meta_title', fn (string $locale) => TextInput::make("meta_title.{$locale}")
                            ->label('Meta judul')
                            ->maxLength(180)
                            ->placeholder($locale === 'id' ? 'Kosongkan untuk memakai judul tulisan' : 'Leave empty to use the post title')
                            ->validationMessages([
                                'max' => 'Meta judul maksimal 180 huruf.',
                            ])),

                        Bilingual::tabs('meta_description', fn (string $locale) => Textarea::make("meta_description.{$locale}")
                            ->label('Meta deskripsi')
                            ->rows(2)
                            ->maxLength(300)
                            ->placeholder($locale === 'id' ? 'Kosongkan untuk memakai ringkasan' : 'Leave empty to use the excerpt')
                            ->helperText($locale === 'id' ? 'Saran panjang 120–160 huruf supaya tidak terpotong di hasil pencarian.' : null)
                            ->validationMessages([
                                'max' => 'Meta deskripsi maksimal 300 huruf.',
                            ])),
                    ]),
            ]);
    }

    /**
     * Isi tulisan: editor teks kaya dengan judul (H2/H3), daftar, tautan,
     * tabel, dan gambar. Gambar disimpan di disk "uploads" folder "posts",
     * nama acak, JPG/PNG/WebP sampai batas unggah server; alamatnya disimpan relatif
     * ("/uploads/posts/...") supaya tidak rusak saat domain berubah.
     */
    protected static function editor(string $locale): RichEditor
    {
        return RichEditor::make("content.{$locale}")
            ->label('Isi tulisan')
            ->fileAttachmentsDisk(Media::diskName())
            ->fileAttachmentsDirectory('posts')
            ->fileAttachmentsVisibility('public')
            ->fileAttachmentsAcceptedFileTypes(ImageUpload::TYPES)
            ->fileAttachmentsMaxSize(ImageUpload::maxKb())
            ->getFileAttachmentUrlUsing(fn (mixed $file): string => Media::url((string) $file) ?? '')
            ->toolbarButtons([
                ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link'],
                ['h2', 'h3'],
                ['blockquote', 'codeBlock', 'bulletList', 'orderedList'],
                ['table', 'attachFiles'],
                ['undo', 'redo'],
            ])
            ->minHeight('260px')
            ->helperText($locale === 'id'
                ? 'Tersedia judul (H2/H3), daftar, tautan, tabel, dan gambar. Gambar di dalam isi: JPG/PNG/WebP, maksimal '.ImageUpload::maxMb().' MB.'
                : null)
            ->validationMessages([
                'max' => 'Isi tulisan terlalu panjang.',
            ]);
    }

    /**
     * Jaring pengaman saat menyimpan:
     * - slug kosong -> diisi otomatis dari judul Indonesia;
     * - tulisan baru atau masih draf yang slug-nya belum diketik manual ->
     *   slug mengikuti judul terbaru;
     * - tulisan yang sudah terbit -> slug TIDAK diubah sendiri (hanya berubah
     *   kalau admin mengetik slug baru).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function siapkanSlug(array $data, ?Post $record): array
    {
        $judul = (string) ($data['title']['id'] ?? $data['title']['en'] ?? '');
        $slug = trim((string) ($data['slug'] ?? ''));
        $otomatis = (bool) ($data['slug_auto'] ?? false);

        $bolehIkutJudul = $record === null || $record->status !== Post::STATUS_PUBLISHED;

        if ($slug === '' || ($otomatis && $bolehIkutJudul && $slug === $record?->slug)) {
            $data['slug'] = Post::uniqueSlug($judul, $record?->getKey());
        }

        return $data;
    }

    /**
     * Slug ikut judul Indonesia selama masih otomatis dan tulisan belum terbit.
     */
    protected static function slugUpdater(string $locale): Closure
    {
        return function (?string $state, Get $get, Set $set, ?Post $record) use ($locale): void {
            if ($locale !== 'id' || ! $get('slug_auto')) {
                return;
            }

            // Setelah terbit, slug tidak berubah sendiri lagi.
            if ($record !== null && $record->status === Post::STATUS_PUBLISHED) {
                return;
            }

            if (blank($state)) {
                $set('slug', '');

                return;
            }

            $set('slug', Post::uniqueSlug((string) $state, $record?->getKey()));
            $set('slug_auto', true);
        };
    }
}
