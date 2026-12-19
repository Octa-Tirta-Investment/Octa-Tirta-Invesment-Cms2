<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListPages extends ListRecords
{
    protected static string $resource = PageResource::class;

    public function getSubheading(): ?string
    {
        return 'Halaman bawaan situs dan halaman tambahan (alamat /halaman/…). Halaman tambahan tampil di menu atas/footer bila dicentang di formulirnya.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah halaman')
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
