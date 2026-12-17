<?php

namespace App\Filament\Resources\People\Pages;

use App\Filament\Resources\People\PersonResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditPerson extends EditRecord
{
    protected static string $resource = PersonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->successNotification(null)
                ->action(function ($record, Action $action): void {
                    if (! PersonResource::hapusAman($record)) {
                        $action->failure();
                    }
                }),
            ForceDeleteAction::make()
                ->successNotification(null)
                ->action(function ($record, Action $action): void {
                    if (! PersonResource::hapusPermanenAman($record)) {
                        $action->failure();
                    }
                }),
            RestoreAction::make(),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Perubahan data orang disimpan';
    }
}
