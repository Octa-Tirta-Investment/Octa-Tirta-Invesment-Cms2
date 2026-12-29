<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Akun Super Admin pertama
    |--------------------------------------------------------------------------
    |
    | Dibaca oleh database/seeders/SuperAdminSeeder saat dijalankan manual
    | (`php artisan db:seed --class=SuperAdminSeeder --force`). Nilainya hanya
    | dipakai untuk membuat akun bila email tersebut belum ada; akun yang sudah
    | ada tidak pernah ditimpa.
    |
    | Dibaca lewat config (bukan env() di dalam seeder) supaya tetap bekerja
    | saat `php artisan config:cache` aktif di production.
    |
    */

    'email' => env('ADMIN_EMAIL'),

    'password' => env('ADMIN_PASSWORD'),

];
