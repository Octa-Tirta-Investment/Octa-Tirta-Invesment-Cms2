<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Partner;
use App\Models\PersonPlacement;
use App\Models\Portfolio;
use App\Models\Service;
use Illuminate\View\View;

class PublicPageController extends Controller
{
    /**
     * Beranda.
     */
    public function home(): View
    {
        $certified = PersonPlacement::query()
            ->where('group', PersonPlacement::GROUP_CERTIFIED)
            ->visible()
            ->whereHas('person')
            ->ordered()
            ->with('person')
            ->get();

        $certificateGroups = Certificate::query()
            ->visible()
            ->ordered()
            ->get()
            ->groupBy('category');

        return $this->render('home', 'public.home', [
            'certified' => $certified,
            'certificateGroups' => $certificateGroups,
            'partners' => Partner::query()->visible()->ordered()->get(),
        ]);
    }

    /**
     * Halaman Manajemen: orang grup "management", satu baris per tingkat.
     */
    public function management(): View
    {
        return $this->people(PersonPlacement::GROUP_MANAGEMENT, 'management');
    }

    /**
     * Halaman Tim Ahli: orang grup "expert", satu baris per tingkat.
     */
    public function experts(): View
    {
        return $this->people(PersonPlacement::GROUP_EXPERT, 'experts');
    }

    /**
     * Halaman Tentang Kami: blok teks (hero + kartu berikon) dari database (Tahap 6B).
     */
    public function about(): View
    {
        return $this->render('about', 'public.about');
    }

    /**
     * Halaman Hubungi Kami: kartu YouTube/WhatsApp/Email dari Pengaturan (Tahap 6A).
     */
    public function contact(): View
    {
        return $this->render('contact', 'public.contact');
    }

    /**
     * Halaman Layanan: 5 layanan dari database (Tahap 6C).
     */
    public function services(): View
    {
        return $this->render('services', 'public.services', [
            'services' => Service::query()->visible()->ordered()->get(),
        ]);
    }

    /**
     * Halaman Portofolio: proyek terbit ditampilkan utuh seperti portofolio.html lama (Tahap 6C).
     */
    public function portfolio(): View
    {
        return $this->render('portfolio', 'public.portfolio', [
            'portfolios' => Portfolio::query()->published()->ordered()->with('images')->get(),
        ]);
    }

    /**
     * Halaman detail proyek: /portofolio/{slug} (Tahap 6C / PRT-3).
     */
    public function portfolioShow(string $slug): View
    {
        $portfolio = Portfolio::query()
            ->where('slug', $slug)
            ->published()
            ->with('images')
            ->firstOrFail();

        return view('public.portfolio-detail', [
            'portfolio' => $portfolio,
        ]);
    }

    /**
     * Halaman daftar orang (Manajemen / Tim Ahli) dikelompokkan per tingkat.
     */
    protected function people(string $group, string $pageKey): View
    {
        $levels = PersonPlacement::query()
            ->where('group', $group)
            ->visible()
            ->whereHas('person')
            ->with('person')
            ->ordered()
            ->get()
            ->groupBy('level');

        return $this->render($pageKey, 'public.people', [
            'group' => $group,
            'levels' => $levels,
        ]);
    }

    /**
     * Ambil halaman dari database lalu tampilkan view-nya.
     *
     * @param  array<string, mixed>  $data
     */
    protected function render(string $key, string $view, array $data = []): View
    {
        $page = Page::query()
            ->where('key', $key)
            ->where('is_published', true)
            ->firstOrFail();

        $sections = PageSection::displayed(
            $page->sections()->where('is_visible', true)->get(),
            $page->key,
        );

        return view($view, array_merge([
            'page' => $page,
            'sections' => $sections,
        ], $data));
    }
}
