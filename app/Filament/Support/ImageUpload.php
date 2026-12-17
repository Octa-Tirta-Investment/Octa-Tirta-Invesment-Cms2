<?php

namespace App\Filament\Support;

use App\Support\ImageOptimizer;
use Closure;
use Filament\Forms\Components\FileUpload;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Unggahan gambar admin: JPG/PNG/WebP, maks 50 MB, disimpan di disk "uploads"
 * dengan nama file acak (lihat docs/prd.md §7). SVG dan berkas lain ditolak
 * lewat daftar acceptedFileTypes dan pemeriksaan isi berkas (GEN-3).
 * Gambar yang lebih lebar dari 1920 px dikecilkan otomatis.
 */
class ImageUpload
{
    /**
     * Batas ukuran berkas gambar yang diunggah (KB): 50 MB. Foto dari HP/kamera
     * (termasuk file besar 15–40 MB) bisa langsung diunggah tanpa dikompres dulu;
     * gambar lebar tetap dikecilkan otomatis oleh ImageOptimizer. Sengaja di bawah
     * batas sementara Livewire (60 MB) supaya berkas kebesaran tetap ditolak
     * dengan pesan yang jelas.
     */
    public const MAX_KB = 51200;

    /**
     * Tipe gambar yang diterima.
     */
    public const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * Unggahan gambar tanpa pemotongan (logo, sertifikat).
     */
    public static function plain(string $name, string $label, string $directory): FileUpload
    {
        return FileUpload::make($name)
            ->label($label)
            ->image()
            ->acceptedFileTypes(self::TYPES)
            ->disk('uploads')
            ->directory($directory)
            ->maxSize(self::MAX_KB)
            ->imagePreviewHeight('120')
            ->rule(static fn (): Closure => self::aturanGambar())
            ->saveUploadedFileUsing(static function (FileUpload $component, TemporaryUploadedFile $file): ?string {
                return ImageOptimizer::store($file, (string) $component->getDirectory(), (string) $component->getDiskName());
            })
            ->validationMessages(self::messages());
    }

    /**
     * Unggahan foto orang. Foto langsung diunggah tanpa dipotong paksa;
     * alat potong hanya opsional lewat tombol pensil. Rasio 4:5
     * (800 × 1000 px) tetap disarankan agar tampilan kartu/lingkaran rapi.
     */
    public static function cropped(string $name, string $label, string $directory, string $ratio = '4:5'): FileUpload
    {
        return self::plain($name, $label, $directory)
            ->imageEditor()
            ->helperText("JPG, PNG, atau WebP, maksimal 50 MB. Foto langsung diunggah; klik ikon pensil bila ingin memotong. Disarankan foto tegak {$ratio} (800 × 1000 px). Untuk mengganti, klik Hapus pada foto lama lalu unggah yang baru.");
    }

    /**
     * Tolak berkas yang bukan gambar raster JPG/PNG/WebP sungguhan
     * (mis. berkas PHP/SVG yang namanya diganti .jpg).
     */
    public static function aturanGambar(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            $berkas = [];
            $daftar = is_array($value) ? $value : [$value];
            array_walk_recursive($daftar, static function (mixed $item) use (&$berkas): void {
                if ($item instanceof UploadedFile) {
                    $berkas[] = $item;
                }
            });

            foreach ($berkas as $satu) {
                $path = $satu->getRealPath();
                $mime = $satu->getMimeType();
                $info = $path && is_file($path) ? @getimagesize($path) : false;

                if ($info === false || ! in_array($mime, self::TYPES, true)) {
                    $fail('Gambar harus berformat JPG, PNG, atau WebP.');

                    return;
                }
            }
        };
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'required' => 'Gambar wajib diunggah.',
            'mimetypes' => 'Gambar harus berformat JPG, PNG, atau WebP.',
            'max' => 'Ukuran gambar maksimal 50 MB.',
            'file' => 'Berkas harus berupa gambar.',
            'uploaded' => 'Gambar gagal diunggah. Coba lagi atau kecilkan ukurannya.',
        ];
    }
}
