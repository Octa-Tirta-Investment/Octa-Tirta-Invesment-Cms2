<?php

namespace App\Filament\Resources\Placements\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

abstract class BaseListPlacements extends ListRecords
{
    public function getSubheading(): ?string
    {
        return static::getResource()::getNavigationLabel().' yang tampil di halaman Tentang Kami.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah orang')
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
