<?php

namespace App\Http\Controllers;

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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Data JSON untuk website utama (halaman statis yang dipublikasikan terpisah).
 *
 * Bentuk datanya sengaja disamakan dengan API lama di api.octatirtainvestment.com
 * (`GET /api/public/{tabel}?lang=id|en&limit=100&page=1` menjawab `{ "data": [...] }`),
 * sehingga halaman statis hanya perlu diarahkan ke CMS ini dan isi yang diubah admin
 * langsung terbaca di website.
 */
class PublicApiController extends Controller
{
    /**
     * Tabel yang boleh dibaca publik. Tabel admin (users, activity_logs, dll) tidak ada.
     *
     * @var array<int, string>
     */
    public const TABLES = [
        'settings',
        'pages',
        'page_sections',
        'menu_items',
        'services',
        'partners',
        'certificates',
        'people',
        'person_placements',
        'posts',
        'portfolios',
        'portfolio_images',
    ];

    public function table(Request $request, string $table): JsonResponse
    {
        if (! in_array($table, self::TABLES, true)) {
            abort(404);
        }

        $bahasa = $request->query('lang') === 'en' ? 'en' : 'id';
        $limit = (int) $request->query('limit', 100);
        $limit = $limit > 0 && $limit <= 100 ? $limit : 100;
        $halaman = max(1, (int) $request->query('page', 1));

        $baris = $this->rows($table, $bahasa);
        $potong = array_slice($baris, ($halaman - 1) * $limit, $limit);

        return response()
            ->json(['data' => $potong])
            // Website utama ada di domain lain (GitHub Pages), datanya publik.
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Cache-Control', 'no-store, max-age=0');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function rows(string $table, string $bahasa): array
    {
        return match ($table) {
            'settings' => $this->settings($bahasa),
            'pages' => $this->pages($bahasa),
            'page_sections' => $this->pageSections($bahasa),
            'menu_items' => $this->menuItems($bahasa),
            'services' => $this->services($bahasa),
            'partners' => $this->partners($bahasa),
            'certificates' => $this->certificates($bahasa),
            'people' => $this->people($bahasa),
            'person_placements' => $this->personPlacements($bahasa),
            'posts' => $this->posts($bahasa),
            'portfolios' => $this->portfolios($bahasa),
            'portfolio_images' => $this->portfolioImages($bahasa),
        };
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function settings(string $bahasa): array
    {
        return Setting::query()
            ->orderBy('id')
            ->get()
            ->map(fn (Setting $setting): array => [
                'id' => $setting->id,
                'group' => $setting->group,
                'key' => $setting->key,
                'value' => $this->terjemahan($setting->value, $bahasa),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function pages(string $bahasa): array
    {
        return Page::query()
            ->where('is_published', true)
            ->orderBy('id')
            ->get()
            ->map(fn (Page $page): array => [
                'id' => $page->id,
                'key' => $page->key,
                'slug' => $page->slug,
                'title' => $this->terjemahan($page->title, $bahasa),
                'meta_title' => $this->terjemahan($page->meta_title, $bahasa),
                'meta_description' => $this->terjemahan($page->meta_description, $bahasa),
                'is_published' => $page->is_published ? 1 : 0,
                'created_at' => $page->created_at?->format('Y-m-d H:i:s'),
                'updated_at' => $page->updated_at?->format('Y-m-d H:i:s'),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function pageSections(string $bahasa): array
    {
        return PageSection::query()
            ->where('is_visible', true)
            ->orderBy('page_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (PageSection $section): array => [
                'id' => $section->id,
                'page_id' => $section->page_id,
                'type' => $section->type,
                'eyebrow' => $this->terjemahan($section->eyebrow, $bahasa),
                'heading' => $this->terjemahan($section->heading, $bahasa),
                'body' => $this->terjemahan($section->body, $bahasa),
                'data' => $this->terjemahan($section->data, $bahasa),
                'media_path' => $section->media_path,
                'sort_order' => $section->sort_order,
                'is_visible' => $section->is_visible ? 1 : 0,
                'created_at' => $section->created_at?->format('Y-m-d H:i:s'),
                'updated_at' => $section->updated_at?->format('Y-m-d H:i:s'),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function menuItems(string $bahasa): array
    {
        return MenuItem::query()
            ->where('is_visible', true)
            ->orderBy('location')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (MenuItem $item): array => [
                'id' => $item->id,
                'location' => $item->location,
                'parent_id' => $item->parent_id,
                'label' => $this->terjemahan($item->label, $bahasa),
                'page_id' => $item->page_id,
                'url' => $item->url,
                'sort_order' => $item->sort_order,
                'is_visible' => $item->is_visible ? 1 : 0,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function services(string $bahasa): array
    {
        return Service::query()
            ->visible()
            ->ordered()
            ->get()
            ->map(fn (Service $service): array => [
                'id' => $service->id,
                'slug' => $service->slug,
                'title' => $this->terjemahan($service->title, $bahasa),
                'summary' => $this->terjemahan($service->summary, $bahasa),
                'body' => $this->terjemahan($service->body, $bahasa),
                'features' => $this->terjemahan($service->features, $bahasa),
                'image_path' => $service->image_path,
                'sort_order' => $service->sort_order,
                'is_visible' => $service->is_visible ? 1 : 0,
                'show_in_footer' => $service->show_in_footer ? 1 : 0,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function partners(string $bahasa): array
    {
        return Partner::query()
            ->visible()
            ->ordered()
            ->get()
            ->map(fn (Partner $partner): array => [
                'id' => $partner->id,
                'name' => $partner->name,
                'caption' => $this->terjemahan($partner->caption, $bahasa),
                'logo_path' => $partner->logo_path,
                'website_url' => $partner->website_url,
                'sort_order' => $partner->sort_order,
                'is_visible' => $partner->is_visible ? 1 : 0,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function certificates(string $bahasa): array
    {
        return Certificate::query()
            ->visible()
            ->ordered()
            ->get()
            ->map(fn (Certificate $certificate): array => [
                'id' => $certificate->id,
                'person_id' => $certificate->person_id,
                'title' => $this->terjemahan($certificate->title, $bahasa),
                'category' => $certificate->category,
                'image_path' => $certificate->image_path,
                'sort_order' => $certificate->sort_order,
                'is_visible' => $certificate->is_visible ? 1 : 0,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function people(string $bahasa): array
    {
        return Person::query()
            ->orderBy('id')
            ->get()
            ->map(fn (Person $person): array => [
                'id' => $person->id,
                'name' => $person->name,
                'photo_path' => $person->photo_path,
                'photo_position' => $person->photo_position,
                'education' => $this->terjemahan($person->education, $bahasa),
                'bio' => $this->terjemahan($person->bio, $bahasa),
                'created_at' => $person->created_at?->format('Y-m-d H:i:s'),
                'updated_at' => $person->updated_at?->format('Y-m-d H:i:s'),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function personPlacements(string $bahasa): array
    {
        return PersonPlacement::query()
            ->visible()
            ->orderBy('group')
            ->ordered()
            ->get()
            ->map(fn (PersonPlacement $placement): array => [
                'id' => $placement->id,
                'person_id' => $placement->person_id,
                'group' => $placement->group,
                'position_title' => $this->terjemahan($placement->position_title, $bahasa),
                'level' => $placement->level,
                'sort_order' => $placement->sort_order,
                'photo_override_path' => $placement->photo_override_path,
                'is_visible' => $placement->is_visible ? 1 : 0,
                'created_at' => $placement->created_at?->format('Y-m-d H:i:s'),
                'updated_at' => $placement->updated_at?->format('Y-m-d H:i:s'),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function posts(string $bahasa): array
    {
        return Post::query()
            ->published()
            ->latestPublished()
            ->get()
            ->map(fn (Post $post): array => [
                'id' => $post->id,
                'type' => $post->type,
                'category_id' => $post->category_id,
                'slug' => $post->slug,
                'title' => $this->terjemahan($post->title, $bahasa),
                'excerpt' => $this->terjemahan($post->excerpt, $bahasa),
                'content' => $this->terjemahan($post->content, $bahasa),
                'cover_path' => $post->cover_path,
                'author_name' => $post->author_name,
                'status' => $post->status,
                'published_at' => $post->published_at?->format('Y-m-d H:i:s'),
                'meta_title' => $this->terjemahan($post->meta_title, $bahasa),
                'meta_description' => $this->terjemahan($post->meta_description, $bahasa),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function portfolios(string $bahasa): array
    {
        return Portfolio::query()
            ->published()
            ->ordered()
            ->get()
            ->map(fn (Portfolio $portfolio): array => [
                'id' => $portfolio->id,
                'slug' => $portfolio->slug,
                'title' => $this->terjemahan($portfolio->title, $bahasa),
                'category' => $this->terjemahan($portfolio->category, $bahasa),
                'summary' => $this->terjemahan($portfolio->summary, $bahasa),
                'blocks' => $this->terjemahan($portfolio->blocks, $bahasa),
                'client' => $portfolio->client,
                'location' => $portfolio->location,
                'capacity' => $portfolio->capacity,
                'year' => $portfolio->year,
                'cover_path' => $portfolio->cover_path,
                'status' => $portfolio->status,
                'is_featured' => $portfolio->is_featured ? 1 : 0,
                'sort_order' => $portfolio->sort_order,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function portfolioImages(string $bahasa): array
    {
        return PortfolioImage::query()
            ->ordered()
            ->get()
            ->map(fn (PortfolioImage $image): array => [
                'id' => $image->id,
                'portfolio_id' => $image->portfolio_id,
                'image_path' => $image->image_path,
                'caption' => $this->terjemahan($image->caption, $bahasa),
                'sort_order' => $image->sort_order,
            ])
            ->all();
    }

    /**
     * Ubah semua teks dwibahasa (bertingkat) menjadi teks satu bahasa.
     * Teks bahasa yang diminta kosong -> pakai bahasa Indonesia (sama seperti HasTranslations).
     */
    protected function terjemahan(mixed $nilai, string $bahasa): mixed
    {
        if (! is_array($nilai)) {
            return $nilai;
        }

        if ($this->dwibahasa($nilai)) {
            foreach ([$bahasa, 'id'] as $kode) {
                $teks = $nilai[$kode] ?? null;

                if (is_string($teks) && trim($teks) !== '') {
                    return $teks;
                }
            }

            return null;
        }

        return array_map(fn (mixed $isi): mixed => $this->terjemahan($isi, $bahasa), $nilai);
    }

    /**
     * Apakah array ini berbentuk {"id": "...", "en": "..."}?
     *
     * @param  array<array-key, mixed>  $nilai
     */
    protected function dwibahasa(array $nilai): bool
    {
        if ($nilai === []) {
            return false;
        }

        if (array_diff(array_keys($nilai), ['id', 'en']) !== []) {
            return false;
        }

        foreach ($nilai as $isi) {
            if (! is_string($isi) && $isi !== null) {
                return false;
            }
        }

        return true;
    }
}
