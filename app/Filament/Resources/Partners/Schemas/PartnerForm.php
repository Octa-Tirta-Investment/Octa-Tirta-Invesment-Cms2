<?php

namespace App\Filament\Resources\Partners\Schemas;

use App\Filament\Support\ImageUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PartnerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama mitra')
                    ->required()
                    ->maxLength(150)
                    ->placeholder('Contoh: Kementerian ESDM')
                    ->helperText('Dipakai juga sebagai teks alternatif (alt) logo.')
                    ->validationMessages([
                        'required' => 'Nama mitra wajib diisi.',
                        'max' => 'Nama mitra maksimal 150 huruf.',
                    ]),

                ImageUpload::plain('logo_path', 'Logo', 'partners')
                    ->required()
                    ->helperText('JPG, PNG, atau WebP, maksimal 50 MB. Lebar 400 px, PNG transparan. Untuk mengganti, klik Hapus pada logo lama lalu unggah yang baru.'),

                TextInput::make('website_url')
                    ->label('URL website (opsional)')
                    ->url()
                    ->maxLength(255)
                    ->placeholder('https://contoh.com')
                    ->helperText('Tulis alamat lengkap dengan https://. Boleh dikosongkan.')
                    ->validationMessages([
                        'url' => 'URL harus diawali http:// atau https://, contoh: https://contoh.com.',
                        'max' => 'URL maksimal 255 huruf.',
                    ]),

                Toggle::make('is_visible')
                    ->label('Tampil di Beranda')
                    ->default(true)
                    ->helperText('Matikan untuk menyembunyikan logo tanpa menghapus.'),
            ]);
    }
}
