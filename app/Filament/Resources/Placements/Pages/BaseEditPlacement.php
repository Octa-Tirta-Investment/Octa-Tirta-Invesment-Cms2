<?php

namespace App\Filament\Resources\Placements\Pages;

use App\Filament\Resources\Placements\Pages\Concerns\SyncsPersonFromPlacementForm;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

abstract class BaseEditPlacement extends EditRecord
{
    use SyncsPersonFromPlacementForm;

    public function getTitle(): string
    {
        return 'Ubah orang di '.static::getResource()::getModelLabel();
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $orang = $this->getRecord()->person;

        $data['person_name'] = $orang?->name;
        $data['person_photo'] = $orang?->photo_path;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->tangkapDataOrang($data);
    }

    protected function afterSave(): void
    {
        $this->simpanOrang();
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Perubahan data disimpan';
    }
}
