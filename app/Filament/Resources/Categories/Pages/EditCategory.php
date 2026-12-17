<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    public function getTitle(): string
    {
        return 'Ubah kategori';
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Slug kategori yang sudah ada tidak ikut berubah saat namanya diganti.
        $data['slug_auto'] = false;

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Perubahan kategori disimpan';
    }
}
