<?php

use App\Http\Controllers\PublicApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Data JSON untuk website utama (halaman statis di GitHub Pages)
|--------------------------------------------------------------------------
| Alamat: GET /api/public/{tabel}?lang=id|en&limit=100&page=1
| Bentuk jawaban sama dengan API lama di api.octatirtainvestment.com, jadi
| halaman statis cukup diarahkan ke CMS ini dan isi yang diubah admin langsung
| terbaca di website. Tanpa sesi dan tanpa cookie (tidak menulis ke tabel
| sessions), karena hanya membaca data publik.
*/

Route::get('/public/{table}', [PublicApiController::class, 'table'])
    ->where('table', implode('|', PublicApiController::TABLES))
    ->name('public.api');
