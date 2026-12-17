<?php

namespace App\Filament\Resources\Placements\Schemas;

use App\Filament\Support\Bilingual;
use App\Filament\Support\ImageUpload;
use App\Models\Person;
use App\Models\PersonPlacement;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class PlacementForm
{
    public static function configure(Schema $schema, string $group): Schema
    {
        $jabatanHelper = match ($group) {
            PersonPlacement::GROUP_EXPERT => 'Boleh dikosongkan. Kalau kosong, badge di halaman Tim Ahli memakai pendidikan orang (dari Data Orang).',
            PersonPlacement::GROUP_CERTIFIED => 'Tampil huruf kapital di kartu Beranda.',
            default => 'Kalau ada koma, teks sebelum koma jadi jabatan dan sesudah koma jadi badge. Contoh: Founder, Board of Director.',
        };

        return $schema
            ->components([
                Select::make('person_id')
                    ->label('Orang')
                    ->relationship('person', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (mixed $state, Set $set): void {
                        $orang = filled($state) ? Person::query()->find($state) : null;
                        $set('person_name', $orang?->name);
                        $set('person_photo', $orang?->photo_path);
                    })
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('group', $group),
                    )
                    ->validationMessages([
                        'required' => 'Pilih orang dulu, atau buat orang baru lewat tombol +.',
                        'unique' => 'Orang ini sudah ada di daftar ini (termasuk data di Sampah). Satu orang hanya bisa muncul sekali di tiap bagian. Pulihkan data dari Sampah atau hapus permanen dulu bila ingin menambah ulang.',
                    ])
                    ->helperText('Pilih dari Data Orang, atau klik tombol + untuk membuat orang baru.')
                    ->createOptionModalHeading('Tambah orang baru')
                    ->createOptionForm([
                        TextInput::make('name')
                            ->label('Nama orang')
                            ->required()
                            ->maxLength(150)
                            ->validationMessages([
                                'required' => 'Nama orang wajib diisi.',
                                'max' => 'Nama orang maksimal 150 huruf.',
                            ]),
                        ImageUpload::cropped('photo_path', 'Foto', 'people'),
                    ]),

                Grid::make(2)
                    ->schema([
                        TextInput::make('person_name')
                            ->label('Nama orang')
                            ->required()
                            ->maxLength(150)
                            ->visible(fn (Get $get): bool => filled($get('person_id')))
                            ->helperText('Mengubah nama di sini berlaku di semua bagian website.')
                            ->validationMessages([
                                'required' => 'Nama orang wajib diisi.',
                                'max' => 'Nama orang maksimal 150 huruf.',
                            ]),

                        Toggle::make('is_visible')
                            ->label('Tampil di website')
                            ->default(true)
                            ->helperText('Matikan untuk menyembunyikan tanpa menghapus.'),
                    ]),

                ImageUpload::cropped('person_photo', 'Foto orang', 'people')
                    ->visible(fn (Get $get): bool => filled($get('person_id')))
                    ->helperText('Berlaku di semua bagian. JPG, PNG, atau WebP, maksimal 50 MB. Foto langsung diunggah; klik ikon pensil bila ingin memotong. Untuk mengganti, klik Hapus pada foto lama lalu unggah yang baru.'),

                Bilingual::tabs('position_title', fn (string $locale) => TextInput::make("position_title.{$locale}")
                    ->label('Jabatan')
                    ->maxLength(150)
                    ->helperText($locale === 'id' ? $jabatanHelper : null)),

                Select::make('level')
                    ->label('Tingkat')
                    ->options(self::levelOptions())
                    ->default(PersonPlacement::MIN_LEVEL)
                    ->required()
                    ->selectablePlaceholder(false)
                    ->validationMessages([
                        'required' => 'Tingkat wajib dipilih.',
                    ])
                    ->helperText('Tingkat 1 paling atas. Orang di tingkat yang sama tampil dalam satu baris.'),

                ImageUpload::cropped('photo_override_path', 'Foto khusus (opsional)', 'people')
                    ->helperText('Kalau diisi, foto ini hanya dipakai di bagian ini. JPG, PNG, atau WebP, maksimal 50 MB. Kosongkan untuk memakai foto orang.'),
            ]);
    }

    /**
     * @return array<int, string>
     */
    public static function levelOptions(): array
    {
        $options = [];

        for ($i = PersonPlacement::MIN_LEVEL; $i <= PersonPlacement::MAX_LEVEL; $i++) {
            $options[$i] = "Tingkat {$i}";
        }

        return $options;
    }

    /**
     * Simpan nama & foto orang dari form penempatan ke data orangnya (berlaku di semua bagian).
     */
    public static function syncPerson(PersonPlacement $placement, ?string $name, ?string $photo): void
    {
        $person = $placement->person;

        if (! $person) {
            return;
        }

        if (filled($name)) {
            $person->name = $name;
        }

        // Foto dikosongkan = hapus foto orang (sama seperti di menu Data Orang).
        $person->photo_path = $photo ?: null;

        if ($person->isDirty()) {
            $person->save();
        }
    }
}
