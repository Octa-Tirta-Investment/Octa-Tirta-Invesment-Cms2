<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Disk penyimpanan media aktif
    |--------------------------------------------------------------------------
    |
    | "uploads" = penyimpanan lokal (folder public/uploads atau UPLOADS_ROOT,
    |             termasuk Render Persistent Disk).
    | "r2"      = Cloudflare R2 (kompatibel S3) untuk penyimpanan permanen.
    |
    | Ganti penyimpanan cukup lewat environment variable MEDIA_DISK, tanpa
    | mengubah kode. Semua unggahan admin dan URL media memakai nilai ini.
    |
    */

    'disk' => env('MEDIA_DISK', 'uploads'),

    /*
    |--------------------------------------------------------------------------
    | Disk sumber migrasi media lama
    |--------------------------------------------------------------------------
    |
    | Perintah `octa:media-migrate` menyalin berkas dari disk ini ke disk aktif.
    | Sumber tidak pernah dihapus.
    |
    */

    'source_disk' => 'uploads',

];
