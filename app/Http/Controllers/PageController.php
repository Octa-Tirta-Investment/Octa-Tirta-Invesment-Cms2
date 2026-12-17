<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\View\View;

/**
 * Halaman buatan admin (Tahap 6B / PG-3): /halaman/{slug}.
 * Hanya berisi blok rich_text dan text_image; halaman belum terbit -> 404.
 */
class PageController extends Controller
{
    public function show(string $slug): View
    {
        $page = Page::query()
            ->whereNull('key')
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        return view('public.page', [
            'page' => $page,
            'sections' => $page->sections()->visible()->get(),
        ]);
    }
}
