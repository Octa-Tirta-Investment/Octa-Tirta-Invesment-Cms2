<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Folder website lama (sumber teks dan media seeder)
    |--------------------------------------------------------------------------
    |
    | Standarnya folder legacy/ di dalam proyek. Jika legacy/ belum diisi
    | (hanya berisi BACA-SAYA.txt), LegacyMedia akan mencari website lama di
    | folder induk proyek (root repo) yang berisi index.html.
    |
    */

    'legacy_path' => env('LEGACY_PATH', base_path('legacy')),

];
