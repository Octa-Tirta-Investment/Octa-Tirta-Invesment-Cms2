<?php

namespace App\Filament\Resources\Portfolios\Pages;

use App\Filament\Concerns\HasSaveAndViewWebsite;
use App\Filament\Resources\Portfolios\PortfolioResource;
use App\Filament\Resources\Portfolios\Schemas\PortfolioForm;
use App\Models\Portfolio;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditPortfolio extends EditRecord
{
    use HasSaveAndViewWebsite;

    protected static string $resource = PortfolioResource::class;

    public function getTitle(): string
    {
        return 'Ubah proyek';
    }

    protected function publicWebsiteUrl(): ?string
    {
        /** @var Portfolio $portfolio */
        $portfolio = $this->getRecord();

        return $portfolio->status === Portfolio::STATUS_PUBLISHED && ! $portfolio->trashed()
            ? $portfolio->url()
            : null;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['slug_auto'] = ($data['status'] ?? Portfolio::STATUS_DRAFT) !== Portfolio::STATUS_PUBLISHED;
        $data['blocks'] = PortfolioForm::siapkanBlokUntukForm($data['blocks'] ?? []);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = PortfolioForm::siapkanSlug($data, $this->getRecord());
        $data['blocks'] = PortfolioForm::rapikanBlokUntukSimpan($data['blocks'] ?? []);
        unset($data['slug_auto']);

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('lihat')
                ->label('Lihat di website')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (Portfolio $record): string => $record->url(), shouldOpenInNewTab: true)
                ->visible(fn (Portfolio $record): bool => $record->status === Portfolio::STATUS_PUBLISHED && ! $record->trashed()),

            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Perubahan proyek disimpan';
    }
}
