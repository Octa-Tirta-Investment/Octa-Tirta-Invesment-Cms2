<?php

namespace App\Filament\Resources\Portfolios\Pages;

use App\Filament\Resources\Portfolios\PortfolioResource;
use App\Filament\Resources\Portfolios\Schemas\PortfolioForm;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreatePortfolio extends CreateRecord
{
    protected static string $resource = PortfolioResource::class;

    public function getTitle(): string
    {
        return 'Tambah proyek';
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = PortfolioForm::siapkanSlug($data, null);
        $data['blocks'] = PortfolioForm::rapikanBlokUntukSimpan($data['blocks'] ?? []);
        unset($data['slug_auto']);

        return $data;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Proyek dibuat. Tambahkan blok konten dan galeri di bawah ini.';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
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
