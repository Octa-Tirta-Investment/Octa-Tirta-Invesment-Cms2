<?php

namespace App\Filament\Resources\People\Schemas;

use App\Filament\Support\Bilingual;
use App\Filament\Support\ImageUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Schema;

class PersonForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Callout::make('Agar tampil di website')
                    ->description('Data Orang hanya menyimpan nama, foto, dan bio. Setelah disimpan, tempatkan orang ini di menu Manajemen, Tim Ahli, atau Bersertifikat supaya benar-benar muncul di halaman website.')
                    ->color('info'),

                TextInput::make('name')
                    ->label('Nama lengkap')
                    ->required()
                    ->maxLength(150)
                    ->placeholder('Contoh: Ir. Wisnu Salman')
                    ->helperText('Dipakai di Manajemen, Tim Ahli, dan Bersertifikat sekaligus.')
                    ->validationMessages([
                        'required' => 'Nama orang wajib diisi.',
                        'max' => 'Nama orang maksimal 150 huruf.',
                    ]),

                ImageUpload::cropped('photo_path', 'Foto', 'people')
                    ->helperText(ImageUpload::petunjuk('Disarankan foto tegak 4:5 (800 × 1000 px). Foto ini dipakai di semua bagian. Untuk mengganti, unggah foto baru; foto lama otomatis terganti.')),

                Select::make('photo_position')
                    ->label('Posisi potong foto')
                    ->options([
                        'center' => 'Tengah (bawaan)',
                        'top' => 'Atas — kepala tidak terpotong untuk foto yang tinggi',
                    ])
                    ->default('center')
                    ->required()
                    ->selectablePlaceholder(false)
                    ->helperText('Dipakai untuk foto bulat di Manajemen dan Tim Ahli.')
                    ->validationMessages([
                        'required' => 'Posisi potong foto wajib dipilih.',
                    ]),

                Bilingual::tabs('education', fn (string $locale) => TextInput::make("education.{$locale}")
                    ->label('Pendidikan')
                    ->maxLength(150)
                    ->placeholder($locale === 'id' ? 'Contoh: Teknik Lingkungan ITB' : 'e.g. Environmental Engineering ITB')
                    ->helperText($locale === 'id' ? 'Tampil sebagai badge di halaman Tim Ahli.' : null)),

                Bilingual::tabs('bio', fn (string $locale) => Textarea::make("bio.{$locale}")
                    ->label('Bio singkat')
                    ->rows(4)
                    ->maxLength(1000)
                    ->placeholder($locale === 'id' ? 'Keterangan singkat tentang orang ini.' : 'A short description of this person.')),
            ]);
    }
}
