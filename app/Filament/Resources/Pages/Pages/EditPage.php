<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Concerns\HasSaveAndViewWebsite;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Schemas\PageForm;
use App\Models\MenuItem;
use App\Models\Page;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditPage extends EditRecord
{
    use HasSaveAndViewWebsite;

    protected static string $resource = PageResource::class;

    protected bool $menuHeader = false;

    protected bool $menuFooter = false;

    public function getTitle(): string
    {
        return 'Ubah halaman';
    }

    protected function publicWebsiteUrl(): ?string
    {
        /** @var Page $page */
        $page = $this->getRecord();

        return $page->is_published && ! $page->trashed() ? $page->url() : null;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Slug halaman yang sudah ada tidak ikut berubah saat judulnya diganti.
        $data['slug_auto'] = false;

        /** @var Page $page */
        $page = $this->getRecord();
        $data['menu_header'] = PageForm::adaDiMenu($page, MenuItem::LOCATION_HEADER);
        $data['menu_footer'] = PageForm::adaDiMenu($page, MenuItem::LOCATION_FOOTER);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = PageForm::siapkanSlug($data, $this->getRecord());
        unset($data['slug_auto']);

        // Pilihan tampil di menu disimpan sebagai item menu, bukan kolom halaman.
        $this->menuHeader = (bool) ($data['menu_header'] ?? false);
        $this->menuFooter = (bool) ($data['menu_footer'] ?? false);
        unset($data['menu_header'], $data['menu_footer']);

        return $data;
    }

    protected function afterSave(): void
    {
        PageForm::simpanMenu($this->getRecord(), $this->menuHeader, $this->menuFooter);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('lihat')
                ->label('Lihat di website')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (Page $record): string => $record->url(), shouldOpenInNewTab: true)
                ->visible(fn (Page $record): bool => $record->is_published),

            DeleteAction::make()
                ->visible(fn (Page $record): bool => ! $record->isFixed()),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Halaman disimpan';
    }
}
