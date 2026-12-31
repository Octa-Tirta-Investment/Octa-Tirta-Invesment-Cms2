<?php

namespace App\Filament\Resources\Placements\Pages;

use App\Filament\Resources\Placements\Pages\Concerns\SyncsPersonFromPlacementForm;
use App\Models\Person;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

abstract class BaseCreatePlacement extends CreateRecord
{
    use SyncsPersonFromPlacementForm;

    /**
     * Datang dari tautan "Tempatkan di ..." setelah menambah Data Orang:
     * orangnya langsung terpilih di formulir (dari ?person=ID).
     */
    public function mount(): void
    {
        parent::mount();

        $id = (int) request()->query('person', 0);

        if ($id <= 0) {
            return;
        }

        $orang = Person::query()->find($id);

        if (! $orang) {
            return;
        }

        $data = $this->form->getRawState();
        $data['person_id'] = $orang->getKey();
        $data['person_name'] = $orang->name;
        $data['person_photo'] = $orang->photo_path;

        $this->form->fill($data);
    }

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
