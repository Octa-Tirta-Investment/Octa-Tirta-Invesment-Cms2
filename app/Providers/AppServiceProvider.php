<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Partner;
use App\Models\Person;
use App\Models\PersonPlacement;
use App\Models\Portfolio;
use App\Models\PortfolioImage;
use App\Models\Post;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Policies\ActivityLogPolicy;
use App\Policies\ContentPolicy;
use App\Policies\MenuItemPolicy;
use App\Policies\SettingPolicy;
use App\Policies\UserPolicy;
use App\Support\ProductionConfig;
use App\Support\SiteChrome;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Production (Render): gagal cepat bila konfigurasi penting belum benar
        // (SQLite, APP_KEY, APP_DEBUG, APP_URL, kredensial R2, folder media).
        // Lalu paksa URL yang dihasilkan memakai https di balik reverse proxy.
        if ($this->app->environment('production')) {
            // Perintah octa:config-check menampilkan daftar masalah dengan rapi
            // (start.sh memanggilnya lebih dulu); perintah/request lain langsung gagal.
            if (! $this->app->runningConsoleCommand('octa:config-check')) {
                ProductionConfig::assertValid();
            }

            URL::forceScheme('https');
        }

        // Policy modul konten: Editor boleh kelola konten & Sampah, hapus permanen hanya Super Admin.
        foreach ([
            Partner::class,
            Person::class,
            PersonPlacement::class,
            Certificate::class,
            Category::class,
            Post::class,
            Service::class,
            Portfolio::class,
            PortfolioImage::class,
            Page::class,
            PageSection::class,
        ] as $model) {
            Gate::policy($model, ContentPolicy::class);
        }

        Gate::policy(MenuItem::class, MenuItemPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Setting::class, SettingPolicy::class);
        Gate::policy(ActivityLog::class, ActivityLogPolicy::class);

        // Catat waktu login terakhir (kolom users.last_login_at).
        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
        });

        // Data bersama layout publik (header, menu, footer, pengaturan).
        View::composer('layouts.public', function ($view): void {
            $view->with(SiteChrome::layout());
        });
    }
}
