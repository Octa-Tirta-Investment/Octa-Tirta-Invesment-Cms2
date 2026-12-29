<?php

namespace App\Filament\Support;

use App\Support\ImageOptimizer;
use App\Support\Media;
use Closure;
use Filament\Forms\Components\FileUpload;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Unggahan gambar admin: JPG/PNG/WebP, disimpan di disk "uploads" dengan nama
 * file acak (lihat docs/prd.md §7). SVG dan berkas lain ditolak lewat daftar
 * acceptedFileTypes dan pemeriksaan isi berkas (GEN-3).
 *
 * Tidak ada batas ukuran khusus dari aplikasi: batasnya mengikuti setelan
 * unggah PHP server (upload_max_filesize / post_max_size), supaya pesan
 * kesalahan selalu cocok dengan kenyataan server. Semua gambar bisa dipotong
 * dan diubah ukurannya lewat tombol editor (ikon pensil) di form, dan gambar
 * yang lebih lebar dari 1920 px otomatis dikecilkan oleh ImageOptimizer.
 */
class ImageUpload
{
    /**
     * Tipe gambar yang diterima.
     */
    public const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * Ruang sisa (dalam KB) untuk field lain di form dan overhead multipart.
     */
    public const CADANGAN_KB = 2048;

    /**
     * Batas ukuran berkas gambar yang diunggah (KB): mengikuti batas unggah
     * PHP server, dikurangi sedikit ruang untuk isian lain di form yang sama.
     * Contoh: PHP 64 MB / 80 MB -> 62 MB.
     */
    public static function maxKb(): int
    {
        $batas = self::batasServerKb();

        if ($batas === null) {
            return 102400; // fallback 100 MB bila setelan PHP tidak terbaca.
        }

        return max(1024, $batas - self::CADANGAN_KB);
    }

    /**
     * Batas ukuran gambar dalam MB untuk kalimat bantuan.
     */
    public static function maxMb(): int
    {
        return (int) floor(self::maxKb() / 1024);
    }

    /**
     * Batas unggah terkecil dari upload_max_filesize & post_max_size (KB).
     */
    public static function batasServerKb(): ?int
    {
        $kandidat = array_filter([
            self::keKb((string) ini_get('upload_max_filesize')),
            self::keKb((string) ini_get('post_max_size')),
        ], fn (?int $nilai): bool => $nilai !== null && $nilai > 0);

        return $kandidat === [] ? null : (int) min($kandidat);
    }

    protected static function keKb(string $nilai): ?int
    {
        $nilai = trim($nilai);

        if ($nilai === '' || $nilai === '0' || $nilai === '-1') {
            return null;
        }

        if (! preg_match('/^(\d+(?:\.\d+)?)\s*([KMG]?)/i', $nilai, $cocok)) {
            return null;
        }

        $angka = (float) $cocok[1];

        return (int) round(match (strtoupper($cocok[2] ?? '')) {
            'G' => $angka * 1024 * 1024,
            'M' => $angka * 1024,
            'K' => $angka,
            default => $angka / 1024,
        });
    }

    /**
     * Kalimat bantuan standar: format, batas server, dan alat editor.
     */
    public static function petunjuk(string $awalan = ''): string
    {
        $awalan = trim($awalan);

        return ($awalan === '' ? '' : $awalan.' ').'JPG, PNG, atau WebP, maksimal '.self::maxMb().' MB. Klik ikon pensil untuk memotong atau mengubah ukuran gambar.';
    }

    /**
     * Unggahan gambar tanpa pemotongan paksa (logo, sertifikat, gambar isi).
     * Editor tetap tersedia lewat ikon pensil.
     */
    public static function plain(string $name, string $label, string $directory): FileUpload
    {
        return FileUpload::make($name)
            ->label($label)
            ->image()
            ->acceptedFileTypes(self::TYPES)
            ->disk(Media::diskName())
            ->directory($directory)
            ->maxSize(self::maxKb())
            ->imagePreviewHeight('120')
            ->imageEditor()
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
            ->helperText(self::petunjuk("Disarankan foto tegak {$ratio} (800 × 1000 px). Foto langsung diunggah; klik ikon pensil bila ingin memotong atau mengubah ukurannya. Untuk mengganti, unggah foto baru; foto lama otomatis terganti."));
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
            'max' => 'Ukuran gambar maksimal '.self::maxMb().' MB (batas unggah server).',
            'file' => 'Berkas harus berupa gambar.',
            'uploaded' => 'Gambar gagal diunggah. Coba lagi atau kecilkan ukurannya.',
        ];
    }
}
