<?php

namespace App\Filament\Pages;

use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Partners\PartnerResource;
use App\Filament\Resources\People\PersonResource;
use App\Filament\Resources\Portfolios\PortfolioResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Models\ActivityLog;
use App\Models\PageSection;
use App\Models\Partner;
use App\Models\Person;
use App\Models\PersonPlacement;
use App\Models\Portfolio;
use App\Models\PortfolioImage;
use App\Models\Post;
use App\Models\Service;
use App\Models\Setting;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Dashboard admin (Tahap 7B / GEN-4, tampilan Tahap 9B): sapaan, aksi cepat,
 * ringkasan jumlah data, perubahan terbaru (khusus Super Admin), dan tautan
 * pengelolaan isi website.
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

        $bolehLog = $user?->can('viewAny', ActivityLog::class) ?? false;
        $bolehKontak = $user?->can('viewAny', Setting::class) ?? false;

        /** @var Collection<int, ActivityLog> $logTerbaru */
        $logTerbaru = $bolehLog
            ? ActivityLog::query()->with('user')->latest('created_at')->latest('id')->limit(8)->get()
            : new Collection;

        $logItems = $logTerbaru->map(function (ActivityLog $log): array {
            $subjek = $log->subjectTitle();
            $modul = $this->moduleLabelForLog($log);
            $adalahOrang = $log->subject_type === Person::class;

            $awalan = match ($log->action) {
                'created' => $adalahOrang ? 'Menambahkan data' : 'Menambahkan',
                'updated' => $adalahOrang ? 'Mengubah data' : 'Mengubah',
                'deleted' => $adalahOrang ? 'Menghapus data' : 'Menghapus',
                'restored' => $adalahOrang ? 'Memulihkan data' : 'Memulihkan',
                'force_deleted' => $adalahOrang ? 'Menghapus permanen data' : 'Menghapus permanen',
                default => $adalahOrang ? 'Mengubah data' : 'Mengubah',
            };

            $akhiran = $adalahOrang ? '' : match ($log->action) {
                'created', 'restored' => 'ke '.$modul,
                'deleted', 'force_deleted' => 'dari '.$modul,
                default => 'di '.$modul,
            };

            $titik = match ($log->action) {
                'created', 'restored' => 'add',
                'updated' => 'edit',
                default => 'del',
            };

            return [
                'awalan' => $awalan,
                'subjek' => $subjek,
                'akhiran' => $akhiran,
                'pengguna' => $log->user?->name ?? 'Sistem',
                'waktu' => $log->created_at?->copy()->locale('id')->translatedFormat('j M, H.i') ?? '-',
                'titik' => $titik,
            ];
        });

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
            'jumlahLayanan' => Service::query()->count(),
            'jumlahPortofolio' => Portfolio::query()->count(),
            'logTerbaru' => $logTerbaru,
            'logItems' => $logItems,
            'bolehLog' => $bolehLog,
            'bolehKontak' => $bolehKontak,
            'bolehBuatArtikel' => $user?->can('create', Post::class) ?? false,
            'bolehBuatMitra' => $user?->can('create', Partner::class) ?? false,
            'bolehBuatOrang' => $user?->can('create', Person::class) ?? false,
            'tautanLog' => $bolehLog ? ActivityLogResource::getUrl('index') : null,
            'sapaan' => $sapaan,
            'namaPengguna' => $user?->name ?? 'Admin',
            'tanggal' => now()->locale('id')->translatedFormat('l, j F Y'),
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
                'kontak' => UmumKontak::getUrl(),
                'teks' => TeksWebsite::getUrl(),
            ],
        ];
    }

    /**
     * Nama modul untuk kalimat log, mengikuti nama menu admin.
     * "Penempatan Orang" diterjemahkan menjadi Manajemen/Tim Ahli/Bersertifikat.
     */
    protected function moduleLabelForLog(ActivityLog $log): string
    {
        if ($log->subject_type === PersonPlacement::class) {
            $changes = $log->changes ?? [];
            $group = $changes['new']['group'] ?? $changes['old']['group'] ?? null;

            if (! is_string($group) || $group === '') {
                $group = PersonPlacement::withTrashed()->whereKey($log->subject_id)->value('group');
            }

            return PersonPlacement::GROUP_LABELS[$group] ?? 'Data Orang';
        }

        return match ($log->subject_type) {
            PageSection::class => 'Halaman',
            PortfolioImage::class => 'Portofolio',
            default => $log->moduleLabel(),
        };
    }
}
