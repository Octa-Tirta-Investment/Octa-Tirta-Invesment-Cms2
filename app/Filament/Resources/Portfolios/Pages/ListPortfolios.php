<?php

namespace App\Filament\Resources\Portfolios\Pages;

use App\Filament\Resources\Portfolios\PortfolioResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListPortfolios extends ListRecords
{
    protected static string $resource = PortfolioResource::class;

    public function getSubheading(): ?string
    {
        return 'Proyek dan pekerjaan yang tampil di halaman Portofolio.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah proyek')
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
