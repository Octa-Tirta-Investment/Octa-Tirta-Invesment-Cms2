<?php

namespace App\Filament\Resources\Partners\Pages;

use App\Filament\Concerns\HasSaveAndViewWebsite;
use App\Filament\Resources\Partners\PartnerResource;
use App\Support\Urls;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditPartner extends EditRecord
{
    use HasSaveAndViewWebsite;

    protected static string $resource = PartnerResource::class;

    protected function publicWebsiteUrl(): ?string
    {
        return Urls::withLocale('/');
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Perubahan mitra disimpan';
    }
}
