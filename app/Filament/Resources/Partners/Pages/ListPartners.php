<?php

namespace App\Filament\Resources\Partners\Pages;

use App\Filament\Resources\Partners\PartnerResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListPartners extends ListRecords
{
    protected static string $resource = PartnerResource::class;

    public function getSubheading(): ?string
    {
        return 'Logo dan nama mitra yang tampil di beranda.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah mitra')
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
