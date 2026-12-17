<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FondasiConfigTest extends TestCase
{
    public function test_timezone_dan_locale_indonesia(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('id', config('app.locale'));
    }

    public function test_disk_uploads_dan_default_filament(): void
    {
        $disk = config('filesystems.disks.uploads');

        $this->assertSame(public_path('uploads'), $disk['root']);
        $this->assertSame('/uploads', $disk['url']);
        $this->assertSame('/uploads/contoh.jpg', Storage::disk('uploads')->url('contoh.jpg'));
        $this->assertSame('public', $disk['visibility']);
        $this->assertSame('uploads', config('filament.default_filesystem_disk'));
    }

    public function test_disk_uploads_bisa_menulis_dan_menghapus(): void
    {
        $nama = '_tes_uploads.txt';

        Storage::disk('uploads')->put($nama, 'halo');

        $this->assertFileExists(public_path('uploads/'.$nama));

        Storage::disk('uploads')->delete($nama);

        $this->assertFileDoesNotExist(public_path('uploads/'.$nama));
    }
}
