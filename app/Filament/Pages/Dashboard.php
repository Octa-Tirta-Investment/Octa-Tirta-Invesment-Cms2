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
use App\Models\Partner;
use App\Models\Person;
use App\Models\Post;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Database\Eloquent\Collection;

/**
 * Dashboard admin (Tahap 7B / GEN-4): ringkasan jumlah data penting dan
 * perubahan terbaru dari Log Aktivitas (hanya tampil untuk Super Admin).
 */
class Dashboard extends BaseDashboard
{
    protected string $view = 'filament.pages.dashboard';

    public function getTitle(): string
    {
        return 'Dashboard';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $bolehLog = auth()->user()?->can('viewAny', ActivityLog::class) ?? false;

        /** @var Collection<int, ActivityLog> $logTerbaru */
        $logTerbaru = $bolehLog
            ? ActivityLog::query()->with('user')->latest('created_at')->latest('id')->limit(8)->get()
            : new Collection;

        return [
            'jumlahMitra' => Partner::query()->count(),
            'jumlahOrang' => Person::query()->count(),
            'jumlahTerbit' => Post::query()->published()->count(),
            'jumlahDraf' => Post::query()->where('status', Post::STATUS_DRAFT)->count(),
            'logTerbaru' => $logTerbaru,
            'bolehLog' => $bolehLog,
            'tautanLog' => $bolehLog ? ActivityLogResource::getUrl('index') : null,
            'tautan' => [
                'mitra' => PartnerResource::getUrl('index'),
                'orang' => PersonResource::getUrl('index'),
                'artikel' => PostResource::getUrl('index'),
                'halaman' => PageResource::getUrl('index'),
                'layanan' => ServiceResource::getUrl('index'),
                'portofolio' => PortfolioResource::getUrl('index'),
            ],
        ];
    }
}
