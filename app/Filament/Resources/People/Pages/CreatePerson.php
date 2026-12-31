<?php

namespace App\Filament\Resources\People\Pages;

use App\Filament\Resources\CertifiedPlacements\CertifiedPlacementResource;
use App\Filament\Resources\ExpertPlacements\ExpertPlacementResource;
use App\Filament\Resources\ManagementPlacements\ManagementPlacementResource;
use App\Filament\Resources\People\PersonResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreatePerson extends CreateRecord
{
    protected static string $resource = PersonResource::class;

    public function getTitle(): string
    {
        return 'Tambah orang';
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Orang berhasil ditambahkan';
    }

    /**
     * Data Orang sendiri tidak tampil di website. Beri tautan langsung ke
     * penempatan Manajemen / Tim Ahli / Bersertifikat supaya orang baru
     * benar-benar muncul di halaman website.
     */
    protected function getCreatedNotification(): ?Notification
    {
        $orang = $this->getRecord();
        $tambahan = is_object($orang) ? '?person='.(int) $orang->getKey() : '';

        return Notification::make()
            ->success()
            ->title('Orang berhasil ditambahkan')
            ->body('Satu langkah lagi: tempatkan orang ini di Manajemen, Tim Ahli, atau Bersertifikat agar tampil di website.')
            ->actions([
                Action::make('manajemen')
                    ->label('Tempatkan di Manajemen')
                    ->url(ManagementPlacementResource::getUrl('create').$tambahan),
                Action::make('tim_ahli')
                    ->label('Tim Ahli')
                    ->url(ExpertPlacementResource::getUrl('create').$tambahan),
                Action::make('bersertifikat')
                    ->label('Bersertifikat')
                    ->url(CertifiedPlacementResource::getUrl('create').$tambahan),
            ])
            ->persistent();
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
