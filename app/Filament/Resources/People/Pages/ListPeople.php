<?php

namespace App\Filament\Resources\People\Pages;

use App\Filament\Resources\People\PersonResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListPeople extends ListRecords
{
    protected static string $resource = PersonResource::class;

    public function getSubheading(): ?string
    {
        return 'Data seluruh orang untuk penempatan Manajemen, Tim Ahli, dan Bersertifikat.';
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
