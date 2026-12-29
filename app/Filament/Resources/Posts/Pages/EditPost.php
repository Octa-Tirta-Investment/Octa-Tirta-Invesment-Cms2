<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Concerns\HasSaveAndViewWebsite;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Posts\Schemas\PostForm;
use App\Models\Post;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditPost extends EditRecord
{
    use HasSaveAndViewWebsite;

    protected static string $resource = PostResource::class;

    public function getTitle(): string
    {
        return 'Ubah tulisan';
    }

    protected function publicWebsiteUrl(): ?string
    {
        /** @var Post $post */
        $post = $this->getRecord();

        return $post->status === Post::STATUS_PUBLISHED ? $post->url() : $post->previewUrl();
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Slug ikut judul hanya selama tulisan belum pernah terbit.
        $data['slug_auto'] = ($data['status'] ?? Post::STATUS_DRAFT) !== Post::STATUS_PUBLISHED;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['updated_by'] = auth()->id();
        $data = PostForm::siapkanSlug($data, $this->getRecord());
        unset($data['slug_auto']);

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pratinjau')
                ->label('Pratinjau')
                ->icon(Heroicon::OutlinedEye)
                ->color('gray')
                ->url(fn (Post $record): string => $record->previewUrl(), shouldOpenInNewTab: true),

            DeleteAction::make(),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Perubahan tulisan disimpan';
    }
}
