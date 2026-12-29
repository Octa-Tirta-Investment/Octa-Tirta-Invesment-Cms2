<?php

namespace App\Filament\Resources\Services\Pages;

use App\Filament\Concerns\HasSaveAndViewWebsite;
use App\Filament\Resources\Services\Schemas\ServiceForm;
use App\Filament\Resources\Services\ServiceResource;
use App\Models\Service;
use App\Support\Urls;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditService extends EditRecord
{
    use HasSaveAndViewWebsite;

    protected static string $resource = ServiceResource::class;

    public function getTitle(): string
    {
        return 'Ubah layanan';
    }

    protected function publicWebsiteUrl(): ?string
    {
        return Urls::withLocale('/layanan');
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['slug_auto'] = false;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = ServiceForm::siapkanSlug($data, $this->getRecord());
        unset($data['slug_auto']);

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('lihat')
                ->label('Lihat di website')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (Service $record): string => Urls::withLocale('/layanan'), shouldOpenInNewTab: true)
                ->visible(fn (Service $record): bool => $record->is_visible),

            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Perubahan layanan disimpan';
    }
}
