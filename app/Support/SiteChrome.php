<?php

namespace App\Support;

use App\Models\MenuItem;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Data bersama untuk layout publik: header, menu, footer, pengaturan situs.
 */
class SiteChrome
{
    /**
     * @return array<string, mixed>
     */
    public static function layout(): array
    {
        return [
            'companyName' => Setting::text('company_name'),
            'headerTagline' => Setting::text('header_tagline'),
            'logoUrl' => Urls::media(Setting::get('logo_path')),
            'faviconUrl' => Urls::media(Setting::get('favicon_path')),
            'headerMenu' => self::menu(MenuItem::LOCATION_HEADER),
            'footerMenu' => self::menu(MenuItem::LOCATION_FOOTER),
            'footerServices' => self::footerServices(),
            'footerTagline' => Setting::text('footer_tagline'),
            'address' => Setting::text('address'),
            'email' => Setting::get('email'),
            'phoneDisplay' => Setting::get('phone_display'),
            // Selalu 628... supaya tautan wa.me benar walau nomor tersimpan format lokal.
            'whatsappNumber' => Contacts::normalizeWhatsApp(Setting::get('whatsapp_number')) ?? '',
            'copyrightText' => self::copyright(),
            'socialLinks' => Contacts::socialLinks([
                'instagram' => Setting::get('instagram_url'),
                'facebook' => Setting::get('facebook_url'),
                'linkedin' => Setting::get('linkedin_url'),
                'youtube' => Setting::get('youtube_url'),
                'tiktok' => Setting::get('tiktok_url'),
                'whatsapp' => Setting::whatsappLink(),
            ]),
            'googleMapsUrl' => Contacts::googleMapsUrl(Setting::get('maps_url')),
            'googleMapsEmbedUrl' => Setting::enabled('maps_enabled')
                ? Contacts::googleMapsEmbedUrl(Setting::get('maps_embed_url'))
                : null,
            'audioUrl' => Setting::enabled('audio_enabled') ? Urls::media(Setting::get('audio_path')) : null,
            'lang' => Urls::languageSwitch(),
            'currentKey' => self::currentPageKey(),
        ];
    }

    /**
     * @return Collection<int, MenuItem>
     */
    protected static function menu(string $location): Collection
    {
        return MenuItem::query()
            ->with([
                'page',
                'children' => fn ($q) => self::hanyaHalamanTayang($q)
                    ->where('is_visible', true)
                    ->with('page'),
            ])
            ->where('location', $location)
            ->whereNull('parent_id')
            ->where('is_visible', true)
            ->tap(fn ($query) => self::hanyaHalamanTayang($query))
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Menu yang menunjuk halaman belum terbit / di Sampah tidak ditampilkan
     * supaya pengunjung tidak mendarat di halaman 404. Menu dengan URL bebas
     * (page_id kosong) tetap tampil.
     */
    protected static function hanyaHalamanTayang(Builder|Relation $query): Builder|Relation
    {
        return $query->where(function (Builder $query): void {
            $query->whereNull('page_id')
                ->orWhereHas('page', fn (Builder $page): Builder => $page->where('is_published', true));
        });
    }

    /**
     * Layanan yang tampil di kolom footer.
     */
    protected static function footerServices(): Collection
    {
        return Service::query()
            ->where('is_visible', true)
            ->where('show_in_footer', true)
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Teks hak cipta dari pengaturan, dengan tahun berjalan otomatis.
     */
    public static function copyright(): string
    {
        $text = (string) Setting::text('copyright_text');

        return preg_replace('/\b(?:19|20)\d{2}\b/', (string) now()->year, $text, 1) ?? $text;
    }

    /**
     * Kunci halaman dari nama rute (mis. "en.home" -> "home", "blog.show" -> "blog").
     */
    protected static function currentPageKey(): ?string
    {
        $name = request()->route()?->getName();

        if (! $name) {
            return null;
        }

        $name = preg_replace('/^en\./', '', $name) ?? $name;

        return explode('.', $name)[0];
    }
}
