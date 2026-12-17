<?php

namespace App\Filament\Resources\ActivityLogs\Pages;

use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use Filament\Resources\Pages\ListRecords;

class ListActivityLogs extends ListRecords
{
    protected static string $resource = ActivityLogResource::class;

    public function getTitle(): string
    {
        return 'Log Aktivitas';
    }

    public function getSubheading(): ?string
    {
        return 'Catatan perubahan yang dilakukan admin. Hanya bisa dibaca, tidak bisa diubah atau dihapus.';
    }
}
