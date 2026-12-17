<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Portfolio;
use App\Models\Post;
use App\Support\Urls;
use Illuminate\Http\Response;

/**
 * Peta situs /sitemap.xml (Tahap 7B / GEN-2): hanya halaman/tulisan/proyek
 * yang terbit, untuk versi Indonesia dan Inggris. Draf, Sampah, dan tautan
 * pratinjau tidak pernah dimasukkan.
 */
class SitemapController extends Controller
{
    public function index(): Response
    {
        $urls = [];

        $halaman = Page::query()
            ->where('is_published', true)
            ->orderBy('id')
            ->get();

        foreach ($halaman as $page) {
            $lastmod = $page->updated_at?->toAtomString();

            $urls[] = ['loc' => Urls::page($page, 'id'), 'lastmod' => $lastmod];
            $urls[] = ['loc' => Urls::page($page, 'en'), 'lastmod' => $lastmod];
        }

        foreach (Post::query()->published()->latestPublished()->get() as $post) {
            $lastmod = $post->updated_at?->toAtomString();

            $urls[] = ['loc' => $post->url('id'), 'lastmod' => $lastmod];
            $urls[] = ['loc' => $post->url('en'), 'lastmod' => $lastmod];
        }

        foreach (Portfolio::query()->published()->ordered()->get() as $portfolio) {
            $lastmod = $portfolio->updated_at?->toAtomString();

            $urls[] = ['loc' => Urls::portfolio($portfolio, 'id'), 'lastmod' => $lastmod];
            $urls[] = ['loc' => Urls::portfolio($portfolio, 'en'), 'lastmod' => $lastmod];
        }

        return response()
            ->view('sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
