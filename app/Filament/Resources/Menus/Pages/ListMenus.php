<?php

namespace App\Filament\Resources\Menus\Pages;

use App\Filament\Resources\Menus\MenuResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListMenus extends ListRecords
{
    protected static string $resource = MenuResource::class;

    public function getSubheading(): ?string
    {
        return 'Menu navigasi yang tampil di bagian atas website.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah menu')
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
