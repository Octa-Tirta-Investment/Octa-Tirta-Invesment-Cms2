<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PublicApiController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\SitemapController;
use App\Support\Urls;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Website publik
|--------------------------------------------------------------------------
| Bahasa Indonesia tanpa awalan, bahasa Inggris dengan awalan /en.
| Tahap 3: Beranda, Manajemen, Tim Ahli, Hubungi Kami, Tentang Kami. Tahap 5: Blog & Artikel.
| Tahap 6B: halaman buatan admin. Tahap 6C: Layanan & Portofolio (termasuk detail proyek).
*/

// Peta situs untuk mesin pencari (Tahap 7B).
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// Data JSON untuk website utama (halaman statis di GitHub Pages).
// Bentuknya sama dengan API lama di api.octatirtainvestment.com.
Route::get('/api/public/{table}', [PublicApiController::class, 'table'])
    ->where('table', implode('|', PublicApiController::TABLES))
    ->name('public.api');

Route::middleware('locale:id')->group(function () {
    Route::get('/', [PublicPageController::class, 'home'])->name('home');
    Route::get('/manajemen', [PublicPageController::class, 'management'])->name('management');
    Route::get('/tim-ahli', [PublicPageController::class, 'experts'])->name('experts');
    Route::get('/tentang-kami', [PublicPageController::class, 'about'])->name('about');
    Route::get('/hubungi-kami', [PublicPageController::class, 'contact'])->name('contact');
    Route::get('/layanan', [PublicPageController::class, 'services'])->name('services');
    Route::get('/portofolio', [PublicPageController::class, 'portfolio'])->name('portfolio');
    Route::get('/portofolio/{slug}', [PublicPageController::class, 'portfolioShow'])->name('portfolio.show');

    // Halaman buatan admin (Tahap 6B)
    Route::get('/halaman/{slug}', [PageController::class, 'show'])->name('page.show');

    Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
    Route::get('/blog/{slug}/pratinjau', [BlogController::class, 'preview'])->name('blog.preview');
    Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');
});

Route::prefix('en')->middleware('locale:en')->group(function () {
    Route::get('/', [PublicPageController::class, 'home'])->name('en.home');
    Route::get('/manajemen', [PublicPageController::class, 'management'])->name('en.management');
    Route::get('/tim-ahli', [PublicPageController::class, 'experts'])->name('en.experts');
    Route::get('/tentang-kami', [PublicPageController::class, 'about'])->name('en.about');
    Route::get('/hubungi-kami', [PublicPageController::class, 'contact'])->name('en.contact');
    Route::get('/layanan', [PublicPageController::class, 'services'])->name('en.services');
    Route::get('/portofolio', [PublicPageController::class, 'portfolio'])->name('en.portfolio');
    Route::get('/portofolio/{slug}', [PublicPageController::class, 'portfolioShow'])->name('en.portfolio.show');
    Route::get('/halaman/{slug}', [PageController::class, 'show'])->name('en.page.show');

    Route::get('/blog', [BlogController::class, 'index'])->name('en.blog.index');
    Route::get('/blog/{slug}/pratinjau', [BlogController::class, 'preview'])->name('en.blog.preview');
    Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('en.blog.show');
});

/*
|--------------------------------------------------------------------------
| Redirect 301 dari URL .html website lama
|--------------------------------------------------------------------------
*/

foreach (Urls::REDIRECTS as $file => $pageKey) {
    Route::redirect('/'.$file, Urls::pathForPageKey($pageKey), 301);
}
