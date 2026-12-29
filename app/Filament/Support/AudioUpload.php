<?php

namespace App\Filament\Support;

use App\Support\Media;
use Filament\Forms\Components\FileUpload;

/**
 * Unggahan audio latar admin (Tahap 6A): MP3/M4A/MPEG, maks 10 MB, disimpan
 * di disk "uploads" dengan nama file acak (docs/prd.md §7).
 */
class AudioUpload
{
    /**
     * Batas ukuran audio (KB) sesuai PRD: 10 MB.
     */
    public const MAX_KB = 10240;

    /**
     * Tipe audio yang diterima: MP3, M4A, MPEG.
     */
    public const TYPES = ['audio/mpeg', 'audio/mp3', 'audio/mp4', 'audio/x-m4a', 'audio/m4a'];

    public static function plain(string $name, string $label): FileUpload
    {
        return FileUpload::make($name)
            ->label($label)
            ->acceptedFileTypes(self::TYPES)
            ->disk(Media::diskName())
            ->directory('audio')
            ->maxSize(self::MAX_KB)
            ->helperText('Format MP3, M4A, atau MPEG, maksimal 10 MB. Untuk mengganti, unggah berkas audio baru; audio lama otomatis terganti.')
            ->validationMessages(self::messages());
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'mimetypes' => 'Audio harus berformat MP3, M4A, atau MPEG.',
            'max' => 'Ukuran audio maksimal 10 MB.',
            'file' => 'Berkas harus berupa audio.',
            'uploaded' => 'Audio gagal diunggah. Coba lagi atau kecilkan ukurannya.',
        ];
    }
}
