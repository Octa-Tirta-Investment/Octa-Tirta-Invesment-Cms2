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
    /**
     * Aturan validasi URL media sosial: kosong boleh, terisi harus http/https valid.
     */
    protected static function aturanUrl(string $pesan): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($pesan): void {
            if (filled($value) && Contacts::validHttpUrl((string) $value) === null) {
                $fail($pesan);
            }
        };
    }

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
                                    ->helperText(ImageUpload::petunjuk('Disarankan PNG transparan/putih, tinggi sekitar 72 px. Untuk mengganti, unggah gambar baru; gambar lama otomatis terganti.')),

                                ImageUpload::plain('favicon_path', 'Favicon', 'umum')
                                    ->helperText(ImageUpload::petunjuk('Ikon kecil di tab browser. Disarankan PNG 64 × 64 px. Untuk mengganti, unggah gambar baru.')),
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

                Section::make('Media sosial')
                    ->description('Ikon media sosial tampil di footer hanya bila alamatnya diisi. YouTube dan WhatsApp juga dipakai di kartu halaman Hubungi Kami.')
                    ->schema([
                        TextInput::make('instagram_url')
                            ->label('Instagram')
                            ->maxLength(255)
                            ->placeholder('https://www.instagram.com/nama-akun')
                            ->rule(static fn (): Closure => self::aturanUrl('Alamat Instagram harus diawali http:// atau https:// dan berupa URL yang benar.'))
                            ->validationMessages(['max' => 'URL Instagram maksimal 255 huruf.']),

                        TextInput::make('facebook_url')
                            ->label('Facebook')
                            ->maxLength(255)
                            ->placeholder('https://www.facebook.com/nama-halaman')
                            ->rule(static fn (): Closure => self::aturanUrl('Alamat Facebook harus diawali http:// atau https:// dan berupa URL yang benar.'))
                            ->validationMessages(['max' => 'URL Facebook maksimal 255 huruf.']),

                        TextInput::make('linkedin_url')
                            ->label('LinkedIn')
                            ->maxLength(255)
                            ->placeholder('https://www.linkedin.com/company/nama-perusahaan')
                            ->rule(static fn (): Closure => self::aturanUrl('Alamat LinkedIn harus diawali http:// atau https:// dan berupa URL yang benar.'))
                            ->validationMessages(['max' => 'URL LinkedIn maksimal 255 huruf.']),

                        TextInput::make('tiktok_url')
                            ->label('TikTok')
                            ->maxLength(255)
                            ->placeholder('https://www.tiktok.com/@nama-akun')
                            ->rule(static fn (): Closure => self::aturanUrl('Alamat TikTok harus diawali http:// atau https:// dan berupa URL yang benar.'))
                            ->validationMessages(['max' => 'URL TikTok maksimal 255 huruf.']),
                    ])
                    ->columns(2),

                Section::make('Google Maps')
                    ->description('Alamat sudah diatur di bagian Kontak di atas. Di sini atur tautan lokasi dan peta yang tampil di halaman Hubungi Kami.')
                    ->schema([
                        TextInput::make('maps_url')
                            ->label('URL Google Maps (tombol buka lokasi)')
                            ->maxLength(500)
                            ->placeholder('https://maps.app.goo.gl/...')
                            ->helperText('Tempel tautan berbagi dari Google Maps (tombol Bagikan). Dipakai untuk tombol "Buka Lokasi di Google Maps".')
                            ->rule(static function (): Closure {
                                return static function (string $attribute, mixed $value, Closure $fail): void {
                                    if (filled($value) && Contacts::googleMapsUrl((string) $value) === null) {
                                        $fail('URL harus berupa tautan Google Maps yang valid, mis. https://maps.app.goo.gl/... atau https://www.google.com/maps/place/... .');
                                    }
                                };
                            })
                            ->validationMessages(['max' => 'URL Google Maps maksimal 500 huruf.']),

                        TextInput::make('maps_embed_url')
                            ->label('URL embed Google Maps')
                            ->maxLength(1000)
                            ->placeholder('https://www.google.com/maps/embed?pb=...')
                            ->helperText('Di Google Maps: Bagikan > Sematkan peta > salin HANYA alamat src (diawali https://www.google.com/maps/embed). Jangan tempel kode <iframe>.')
                            ->rule(static function (): Closure {
                                return static function (string $attribute, mixed $value, Closure $fail): void {
                                    if (filled($value) && Contacts::googleMapsEmbedUrl((string) $value) === null) {
                                        $fail('URL embed harus diawali https://www.google.com/maps/embed (bukan kode HTML <iframe>).');
                                    }
                                };
                            })
                            ->validationMessages(['max' => 'URL embed Google Maps maksimal 1000 huruf.']),

                        Toggle::make('maps_enabled')
                            ->label('Tampilkan peta di halaman Hubungi Kami')
                            ->helperText('Matikan untuk menyembunyikan peta dan tombol lokasi tanpa menghapus alamatnya.'),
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
