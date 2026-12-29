<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Post;
use App\Models\User;
use App\Support\Urls;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogController extends Controller
{
    /**
     * Jumlah kartu tulisan per halaman di /blog (docs/scope/tahap 5).
     */
    public const PER_HALAMAN = 9;

    /**
     * Daftar Artikel & Blog: tab Semua/Artikel/Blog, filter kategori, kotak cari,
     * paginasi 9 kartu. Hanya tulisan yang sudah terbit yang ikut.
     */
    public function index(Request $request): View
    {
        $tipe = $this->tipe($request);

        $kategoriSlug = $this->slugKategori($request);

        $cari = $this->cari($request);

        // Urutan mengikuti website lama (blog.html): tulisan yang lebih dulu dibuat
        // tampil lebih atas, bukan yang terbaru. Agar tampilan /blog sama dengan
        // https://octatirtainvestment.com.
        $posts = Post::query()
            ->published()
            ->with('category')
            ->ofType($tipe)
            ->inCategorySlug($kategoriSlug)
            ->search($cari)
            ->orderBy('published_at')
            ->orderBy('id')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        // Jumlah tulisan per tab (mengikuti filter kategori & pencarian yang aktif).
        $terfilter = Post::query()->published()->inCategorySlug($kategoriSlug)->search($cari);

        $jumlah = [
            'semua' => (clone $terfilter)->count(),
            Post::TYPE_ARTIKEL => (clone $terfilter)->where('type', Post::TYPE_ARTIKEL)->count(),
            Post::TYPE_BLOG => (clone $terfilter)->where('type', Post::TYPE_BLOG)->count(),
        ];

        $page = Page::query()->where('key', 'blog')->where('is_published', true)->firstOrFail();

        return view('public.blog', [
            'page' => $page,
            'sections' => PageSection::displayed(
                $page->sections()->where('is_visible', true)->get(),
                $page->key,
            ),
            'posts' => $posts,
            'categories' => Category::query()->ordered()->get(),
            'jumlah' => $jumlah,
            'terbitTotal' => Post::query()->published()->count(),
            'tipeAktif' => $tipe,
            'kategoriAktif' => $kategoriSlug,
            'cari' => $cari,
            'blogUrl' => Urls::withLocale('/blog'),
        ]);
    }

    /**
     * Halaman detail tulisan /blog/{slug}. Draf dan tulisan terjadwal tidak
     * bisa dibuka lewat alamat ini (404), termasuk kalau alamatnya ditebak.
     */
    public function show(string $slug): View
    {
        $post = Post::query()
            ->published()
            ->with('category')
            ->where('slug', $slug)
            ->firstOrFail();

        return $this->detail($post, false);
    }

    /**
     * Pratinjau tulisan (termasuk draf & terjadwal) — hanya untuk admin yang
     * sedang login. Pengunjung biasa mendapat 404 supaya isi belum terbit
     * tidak bocor.
     */
    public function preview(Request $request, string $slug): View
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->canAccessPanel(Filament::getPanel('admin'))) {
            abort(404);
        }

        $post = Post::query()
            ->with('category')
            ->where('slug', $slug)
            ->firstOrFail();

        return $this->detail($post, true);
    }

    protected function detail(Post $post, bool $pratinjau): View
    {
        $page = Page::query()->where('key', 'blog')->where('is_published', true)->first();

        return view('public.blog-detail', [
            'page' => $page,
            'sections' => collect(),
            'post' => $post,
            'terkait' => $post->related(3),
            'pratinjau' => $pratinjau,
            'blogUrl' => Urls::withLocale('/blog'),
        ]);
    }

    /**
     * Tipe dari query string; nilai asing dianggap semua.
     */
    protected function tipe(Request $request): ?string
    {
        $tipe = $request->query('tipe');

        return is_string($tipe) && isset(Post::TYPE_LABELS[$tipe]) ? $tipe : null;
    }

    /**
     * Kategori dari query string (?kategori=slug), apa adanya. Slug yang tidak
     * terdaftar tetap dipakai menyaring sehingga hasilnya kosong (bukan
     * diabaikan diam-diam).
     */
    protected function slugKategori(Request $request): ?string
    {
        $slug = $request->query('kategori');

        if (! is_string($slug)) {
            return null;
        }

        $slug = trim($slug);

        return $slug === '' ? null : $slug;
    }

    /**
     * Kata kunci pencarian dari query string; kosong jadi null.
     */
    protected function cari(Request $request): ?string
    {
        $cari = $request->query('cari');

        if (! is_string($cari)) {
            return null;
        }

        $cari = trim($cari);

        return $cari === '' ? null : $cari;
    }
}
