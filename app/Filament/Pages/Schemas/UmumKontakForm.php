<?php

namespace App\Filament\Pages\Schemas;

use App\Filament\Support\AudioUpload;
use App\Filament\Support\Bilingual;
use App\Filament\Support\ImageUpload;
use App\Support\Contacts;
use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Form halaman admin "Umum & Kontak" (Tahap 6A / SET-1, SET-2).
 */
class UmumKontakForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas perusahaan')
                    ->description('Tampil di header (logo, nama, tagline) dan footer semua halaman.')
                    ->schema([
                        Bilingual::tabs('company_name', fn (string $locale): TextInput => TextInput::make("company_name.{$locale}")
                            ->label('Nama perusahaan')
                            ->required($locale === 'id')
                            ->maxLength(120)
                            ->placeholder('PT. OCTA TIRTA INVESTMENT')
                            ->validationMessages([
                                'required' => 'Nama perusahaan (Indonesia) wajib diisi.',
                                'max' => 'Nama perusahaan maksimal 120 huruf.',
                            ])),

                        Bilingual::tabs('header_tagline', fn (string $locale): TextInput => TextInput::make("header_tagline.{$locale}")
                            ->label('Tagline header')
                            ->maxLength(120)
                            ->placeholder('Water Engineering Solutions')
                            ->helperText($locale === 'id' ? 'Tulisan kecil di bawah nama perusahaan pada header.' : null)),

                        Bilingual::tabs('footer_tagline', fn (string $locale): TextInput => TextInput::make("footer_tagline.{$locale}")
                            ->label('Tagline footer')
                            ->maxLength(200)
                            ->placeholder('Solusi Rekayasa Air & Limbah Dengan Teknologi Berkelanjutan.')
                            ->validationMessages([
                                'max' => 'Tagline footer maksimal 200 huruf.',
                            ])),

                        Grid::make(2)
                            ->schema([
                                ImageUpload::plain('logo_path', 'Logo', 'umum')
                                    ->helperText('JPG, PNG, atau WebP, maksimal 50 MB. Disarankan PNG transparan/putih, tinggi sekitar 72 px. Untuk mengganti, klik × pada berkas lama dulu lalu unggah yang baru.'),

                                ImageUpload::plain('favicon_path', 'Favicon', 'umum')
                                    ->helperText('Ikon kecil di tab browser. JPG, PNG, atau WebP, maksimal 50 MB. Disarankan PNG 64 × 64 px. Untuk mengganti, klik × pada berkas lama dulu.'),
                            ]),

                        Bilingual::tabs('copyright_text', fn (string $locale): TextInput => TextInput::make("copyright_text.{$locale}")
                            ->label('Teks hak cipta')
                            ->maxLength(200)
                            ->placeholder('© 2025 PT. Octa Tirta Investment • All Rights Reserved')
                            ->helperText($locale === 'id' ? 'Tahun berjalan diisi otomatis saat ditampilkan (mis. © 2026).' : null)
                            ->validationMessages([
                                'max' => 'Teks hak cipta maksimal 200 huruf.',
                            ])),
                    ]),

                Section::make('Kontak')
                    ->description('Dipakai di footer dan halaman Hubungi Kami. Cukup diubah di sini.')
                    ->schema([
                        Bilingual::tabs('address', fn (string $locale): Textarea => Textarea::make("address.{$locale}")
                            ->label('Alamat')
                            ->rows(2)
                            ->maxLength(300)
                            ->placeholder('Alamat: Jl. Belitung No.3F, Merdeka, Kec. Sumur Bandung, Kota Bandung, Jawa Barat 40113.')
                            ->validationMessages([
                                'max' => 'Alamat maksimal 300 huruf.',
                            ])),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('email')
                                    ->label('Email')
                                    ->email()
                                    ->maxLength(120)
                                    ->placeholder('office@octa818.com')
                                    ->helperText('Kosongkan untuk menyembunyikan tombol Email di halaman Hubungi Kami.')
                                    ->validationMessages([
                                        'email' => 'Format email tidak benar. Contoh: office@octa818.com.',
                                        'max' => 'Email maksimal 120 huruf.',
                                    ]),

                                TextInput::make('phone_display')
                                    ->label('Telepon (yang ditampilkan)')
                                    ->maxLength(40)
                                    ->placeholder('0815-188-4883')
                                    ->helperText('Ditampilkan di footer dan kartu WhatsApp. Bebas format, mis. 0815-188-4883.')
                                    ->validationMessages([
                                        'max' => 'Telepon maksimal 40 huruf.',
                                    ]),
                            ]),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('whatsapp_number')
                                    ->label('Nomor WhatsApp')
                                    ->maxLength(30)
                                    ->placeholder('0815-188-4883')
                                    ->helperText('Boleh ditulis 0815-188-4883 atau +62 815 188 4883; otomatis disimpan jadi 628151884883 dan dipakai untuk tautan wa.me.')
                                    ->rule(static function (): Closure {
                                        return static function (string $attribute, mixed $value, Closure $fail): void {
                                            if (filled($value) && Contacts::normalizeWhatsApp((string) $value) === null) {
                                                $fail('Nomor WhatsApp tidak valid. Contoh: 0815-188-4883 atau +62 815 188 4883.');
                                            }
                                        };
                                    }),

                                TextInput::make('youtube_url')
                                    ->label('URL YouTube (opsional)')
                                    ->url()
                                    ->maxLength(255)
                                    ->placeholder('https://youtube.com/@nama-channel')
                                    ->helperText('Kosongkan untuk menyembunyikan tombol YouTube di halaman Hubungi Kami.')
                                    ->validationMessages([
                                        'url' => 'Alamat YouTube harus diawali http:// atau https://.',
                                        'max' => 'URL YouTube maksimal 255 huruf.',
                                    ]),
                            ]),
                    ]),

                Section::make('Audio latar')
                    ->description('Musik yang diputar otomatis di semua halaman publik (tombol nyala/mati ada di pojok kanan bawah).')
                    ->schema([
                        AudioUpload::plain('audio_path', 'Berkas audio (MP3/M4A/MPEG)'),

                        Toggle::make('audio_enabled')
                            ->label('Putar audio latar')
                            ->helperText('Matikan untuk menyembunyikan pemutar audio di seluruh halaman tanpa menghapus berkasnya.'),
                    ]),
            ]);
    }
}
