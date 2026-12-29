<?php

namespace App\Filament\Resources\Certificates\Pages;

use App\Filament\Concerns\HasSaveAndViewWebsite;
use App\Filament\Resources\Certificates\CertificateResource;
use App\Support\Urls;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditCertificate extends EditRecord
{
    use HasSaveAndViewWebsite;

    protected function publicWebsiteUrl(): ?string
    {
        return Urls::withLocale('/');
    }

    public function getTitle(): string
    {
        return 'Ubah sertifikat';
    }

    protected static string $resource = CertificateResource::class;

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
        return 'Perubahan sertifikat disimpan';
    }
}
