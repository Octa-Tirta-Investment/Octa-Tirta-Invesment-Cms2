<?php

namespace App\Support;

use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Portfolio;

/**
 * Pembentuk URL: media, halaman ID/EN, menu, dan peta URL lama.
 */
class Urls
{
    /**
     * URL halaman publik untuk setiap kunci halaman.
     */
    public const PATHS = [
        'home' => '/',
        'about' => '/tentang-kami',
        'management' => '/manajemen',
        'experts' => '/tim-ahli',
        'portfolio' => '/portofolio',
        'services' => '/layanan',
        'blog' => '/blog',
        'contact' => '/hubungi-kami',
    ];

    /**
     * Berkas website lama yang dialihkan (301) ke halaman baru.
     */
    public const REDIRECTS = [
        'index.html' => 'home',
        'tentang.html' => 'about',
        'Manajemen.html' => 'management',
        'tim_ahli.html' => 'experts',
        'portofolio.html' => 'portfolio',
        'layanan.html' => 'services',
        'blog.html' => 'blog',
        'hubungi.html' => 'contact',
    ];

    /**
     * URL berkas di disk "uploads".
     */
    public static function media(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return asset('uploads/'.ltrim($path, '/'));
    }

    public static function home(?string $locale = null): string
    {
        return self::withLocale('/', $locale);
    }

    public static function pathForPageKey(string $key): string
    {
        return self::PATHS[$key] ?? '/';
    }

    public static function pagePath(Page $page): string
    {
        if ($page->key !== null && isset(self::PATHS[$page->key])) {
            return self::PATHS[$page->key];
        }

        // Halaman buatan admin (Tahap 6B) selalu di bawah /halaman/.
        return '/halaman/'.$page->slug;
    }

    public static function withLocale(string $path, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $path = '/'.trim($path, '/');

        if ($locale === 'en') {
            return $path === '/' ? url('/en') : url('/en'.$path);
        }

        return url($path);
    }

    public static function page(Page $page, ?string $locale = null): string
    {
        return self::withLocale(self::pagePath($page), $locale);
    }

    /**
     * URL halaman detail proyek portofolio.
     */
    public static function portfolio(Portfolio $portfolio, ?string $locale = null): string
    {
        return self::withLocale('/portofolio/'.$portfolio->slug, $locale);
    }

    /**
     * URL sebuah item menu: halaman dari page_id, atau url bebas.
     */
    public static function menu(MenuItem $item, ?string $locale = null): string
    {
        if ($item->page) {
            return self::page($item->page, $locale);
        }

        if ($item->url) {
            return self::legacyOrExternal($item->url, $locale);
        }

        return '#';
    }

    /**
     * Alamat .html lama diubah ke URL halaman baru; URL luar dibiarkan apa adanya.
     */
    public static function legacyOrExternal(string $url, ?string $locale = null): string
    {
        if (preg_match('#^(https?:)?//#i', $url)
            || str_starts_with($url, 'mailto:')
            || str_starts_with($url, 'tel:')
            || str_starts_with($url, '#')
            || str_starts_with($url, '/')) {
            return $url;
        }

        $file = basename((string) parse_url($url, PHP_URL_PATH));

        if (isset(self::REDIRECTS[$file])) {
            return self::withLocale(self::pathForPageKey(self::REDIRECTS[$file]), $locale);
        }

        return $url;
    }

    /**
     * Alamat tombol ID/EN untuk halaman yang sedang dibuka.
     *
     * @return array{id: string, en: string, current: string}
     */
    public static function languageSwitch(): array
    {
        $path = trim(request()->path(), '/');
        $isEn = $path === 'en' || str_starts_with($path, 'en/');
        $base = $isEn ? trim(substr($path, 2), '/') : $path;

        return [
            'id' => url($base === '' ? '/' : $base),
            'en' => url($base === '' ? 'en' : 'en/'.$base),
            'current' => $isEn ? 'en' : 'id',
        ];
    }
}
