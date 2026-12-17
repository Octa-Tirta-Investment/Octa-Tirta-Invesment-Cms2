<?php

namespace App\Filament\Resources\Certificates\Schemas;

use App\Filament\Support\Bilingual;
use App\Filament\Support\ImageUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CertificateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Bilingual::tabs('title', fn (string $locale) => TextInput::make("title.{$locale}")
                    ->label('Judul sertifikat')
                    ->required($locale === 'id')
                    ->maxLength(150)
                    ->placeholder($locale === 'id' ? 'Contoh: SERTIFIKAT KOMPETENSI' : 'e.g. COMPETENCY CERTIFICATE')
                    ->validationMessages([
                        'required' => 'Judul sertifikat (Indonesia) wajib diisi.',
                        'max' => 'Judul sertifikat maksimal 150 huruf.',
                    ])),

                TextInput::make('category')
                    ->label('Kategori')
                    ->required()
                    ->maxLength(50)
                    ->datalist(['PPPA', 'AMDAL'])
                    ->placeholder('Contoh: PPPA')
                    ->helperText('Sertifikat dengan kategori sama digabung dalam satu kartu di Beranda. Tulis persis sama supaya tergabung.')
                    ->validationMessages([
                        'required' => 'Kategori wajib diisi.',
                        'max' => 'Kategori maksimal 50 huruf.',
                    ]),

                ImageUpload::plain('image_path', 'Gambar sertifikat', 'certificates')
                    ->required()
                    ->helperText('JPG, PNG, atau WebP, maksimal 50 MB. Sisi panjang sekitar 1600 px, tampil utuh tanpa dipotong. Di Beranda gambar dibuka lewat lightbox. Untuk mengganti, klik Hapus pada gambar lama lalu unggah yang baru.'),

                Select::make('person_id')
                    ->label('Pemilik (opsional)')
                    ->relationship('person', 'name')
                    ->searchable()
                    ->preload()
                    ->helperText('Boleh dikosongkan.'),

                Toggle::make('is_visible')
                    ->label('Tampil di Beranda')
                    ->default(true)
                    ->helperText('Matikan untuk menyembunyikan tanpa menghapus.'),
            ]);
    }
}
