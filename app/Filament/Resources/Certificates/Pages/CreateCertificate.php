<?php

namespace App\Filament\Resources\Certificates\Pages;

use App\Filament\Resources\Certificates\CertificateResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateCertificate extends CreateRecord
{
    public function getTitle(): string
    {
        return 'Tambah sertifikat';
    }

    protected static string $resource = CertificateResource::class;

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Sertifikat berhasil ditambahkan di urutan terakhir';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Simpan');
    }

    protected function getCreateAnotherFormAction(): Action
    {
        return parent::getCreateAnotherFormAction()->label('Simpan & tambah lagi');
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()->label('Batal');
    }
}
