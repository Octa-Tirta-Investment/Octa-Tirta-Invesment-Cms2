<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Schemas\PageForm;
use App\Models\Page;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    public function getTitle(): string
    {
        return 'Ubah halaman';
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Slug halaman yang sudah ada tidak ikut berubah saat judulnya diganti.
        $data['slug_auto'] = false;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = PageForm::siapkanSlug($data, $this->getRecord());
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
                ->url(fn (Page $record): string => $record->url(), shouldOpenInNewTab: true)
                ->visible(fn (Page $record): bool => $record->is_published),

            DeleteAction::make()
                ->visible(fn (Page $record): bool => ! $record->isFixed()),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Halaman disimpan';
    }
}
