<?php

namespace App\Filament\Resources\Placements\Pages;

use App\Filament\Resources\Placements\Pages\Concerns\SyncsPersonFromPlacementForm;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

abstract class BaseCreatePlacement extends CreateRecord
{
    use SyncsPersonFromPlacementForm;

    public function getTitle(): string
    {
        return 'Tambah orang di '.static::getResource()::getModelLabel();
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = $this->tangkapDataOrang($data);
        $data['group'] = $this->getResource()::group();

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->simpanOrang();
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Data berhasil ditambahkan di urutan terakhir';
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
