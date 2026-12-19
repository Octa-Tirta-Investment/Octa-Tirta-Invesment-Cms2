<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Schemas\PageForm;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    protected bool $menuHeader = true;

    protected bool $menuFooter = false;

    public function getTitle(): string
    {
        return 'Tambah halaman';
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = PageForm::siapkanSlug($data, null);
        unset($data['slug_auto']);

        // Pilihan tampil di menu disimpan sebagai item menu, bukan kolom halaman.
        $this->menuHeader = (bool) ($data['menu_header'] ?? false);
        $this->menuFooter = (bool) ($data['menu_footer'] ?? false);
        unset($data['menu_header'], $data['menu_footer']);

        return $data;
    }

    protected function afterCreate(): void
    {
        PageForm::simpanMenu($this->getRecord(), $this->menuHeader, $this->menuFooter);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Halaman dibuat. Tambahkan bagian (blok isi) di bawah ini.';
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
