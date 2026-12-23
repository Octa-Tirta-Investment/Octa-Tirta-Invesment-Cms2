<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Menus\MenuResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Partners\PartnerResource;
use App\Filament\Resources\People\PersonResource;
use App\Filament\Resources\Portfolios\PortfolioResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Person;
use App\Models\Portfolio;
use App\Models\Post;
use App\Models\Service;
use App\Models\Setting;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;

/**
 * Dashboard admin: sapaan, aksi cepat, ringkasan jumlah data, daftar isi yang
 * menunggu terbit (draf artikel & halaman belum terbit), dan tautan pengelolaan
 * isi website. Riwayat perubahan ada di menu Log Aktivitas (khusus Super Admin).
 */
class Dashboard extends BaseDashboard
{
    protected string $view = 'filament.pages.dashboard';

    protected static ?string $navigationLabel = 'Dasbor';

    public function getTitle(): string
    {
        return 'Dasbor';
    }

    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = auth()->user();

        $bolehKontak = $user?->can('viewAny', Setting::class) ?? false;
        $bolehArtikel = $user?->can('viewAny', Post::class) ?? false;
        $bolehHalaman = $user?->can('viewAny', Page::class) ?? false;

        $jam = (int) now()->format('H');

        $sapaan = match (true) {
            $jam < 11 => 'Selamat pagi',
            $jam < 15 => 'Selamat siang',
            $jam < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        return [
            'jumlahMitra' => Partner::query()->count(),
            'jumlahOrang' => Person::query()->count(),
            'jumlahTerbit' => Post::query()->published()->count(),
            'jumlahDraf' => Post::query()->where('status', Post::STATUS_DRAFT)->count(),
            'jumlahArtikel' => Post::query()->count(),
            'jumlahLayanan' => Service::query()->count(),
            'jumlahPortofolio' => Portfolio::query()->count(),
            'jumlahMenu' => MenuItem::query()->count(),
            'menunggu' => $this->menungguTerbit($bolehArtikel, $bolehHalaman),
            'bolehKontak' => $bolehKontak,
            'bolehBuatArtikel' => $user?->can('create', Post::class) ?? false,
            'bolehBuatMitra' => $user?->can('create', Partner::class) ?? false,
            'bolehBuatOrang' => $user?->can('create', Person::class) ?? false,
            'sapaan' => $sapaan,
            'namaPengguna' => $user?->name ?? 'Admin',
            'tanggal' => now()->locale('id')->translatedFormat('l, j F Y'),
            'loginTerakhir' => $user?->last_login_at?->copy()->locale('id')->translatedFormat('j M Y, H.i'),
            'tautanWebsite' => url('/'),
            'tautan' => [
                'mitra' => PartnerResource::getUrl('index'),
                'mitra_baru' => PartnerResource::getUrl('create'),
                'orang' => PersonResource::getUrl('index'),
                'orang_baru' => PersonResource::getUrl('create'),
                'artikel' => PostResource::getUrl('index'),
                'artikel_baru' => PostResource::getUrl('create'),
                'halaman' => PageResource::getUrl('index'),
                'layanan' => ServiceResource::getUrl('index'),
                'portofolio' => PortfolioResource::getUrl('index'),
                'menu' => MenuResource::getUrl('index'),
                'kontak' => UmumKontak::getUrl(),
                'teks' => TeksWebsite::getUrl(),
            ],
        ];
    }

    /**
     * Isi website yang belum tayang: artikel berstatus draf atau terjadwal,
     * serta halaman tambahan yang belum diterbitkan.
     *
     * @return Collection<int, array{jenis: string, judul: string, status: string, waktu: string, url: string}>
     */
    protected function menungguTerbit(bool $bolehArtikel, bool $bolehHalaman): Collection
    {
        $daftar = collect();

        if ($bolehArtikel) {
            $artikel = Post::query()
                ->where(function ($query): void {
                    $query->where('status', Post::STATUS_DRAFT)
                        ->orWhere(function ($query): void {
                            $query->where('status', Post::STATUS_PUBLISHED)
                                ->where('published_at', '>', now());
                        });
                })
                ->orderByDesc('updated_at')
                ->limit(5)
                ->get();

            foreach ($artikel as $post) {
                $terjadwal = $post->status === Post::STATUS_PUBLISHED;

                $daftar->push([
                    'jenis' => 'Artikel',
                    'judul' => $post->t('title') ?: '(tanpa judul)',
                    'status' => $terjadwal
                        ? 'Terjadwal '.$post->published_at?->locale('id')->translatedFormat('j M Y, H.i')
                        : 'Draf',
                    'waktu' => $post->updated_at?->copy()->locale('id')->translatedFormat('j M Y, H.i') ?? '-',
                    'url' => PostResource::getUrl('edit', ['record' => $post]),
                ]);
            }
        }

        if ($bolehHalaman) {
            $halaman = Page::query()
                ->whereNull('key')
                ->where('is_published', false)
                ->orderByDesc('updated_at')
                ->limit(5)
                ->get();

            foreach ($halaman as $page) {
                $daftar->push([
                    'jenis' => 'Halaman',
                    'judul' => $page->t('title') ?: $page->slug,
                    'status' => 'Belum terbit',
                    'waktu' => $page->updated_at?->copy()->locale('id')->translatedFormat('j M Y, H.i') ?? '-',
                    'url' => PageResource::getUrl('edit', ['record' => $page]),
                ]);
            }
        }

        return $daftar->take(6)->values();
    }
}
