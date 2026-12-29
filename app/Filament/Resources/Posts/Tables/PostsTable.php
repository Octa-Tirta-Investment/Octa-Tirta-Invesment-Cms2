<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Models\Category;
use App\Models\Post;
use App\Support\Media;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover_path')
                    ->label('Sampul')
                    ->disk(Media::diskName())
                    ->imageHeight(40)
                    ->imageWidth(70)
                    ->extraImgAttributes(['style' => 'object-fit: cover;'])
                    ->checkFileExistence(false)
                    ->toggleable(),

                TextColumn::make('title')
                    ->label('Judul')
                    ->state(fn (Post $record): ?string => $record->t('title', 'id'))
                    ->description(fn (Post $record): ?string => filled($record->t('title', 'en')) && $record->t('title', 'en') !== $record->t('title', 'id') ? $record->t('title', 'en') : null)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->search($search))
                    ->wrap(),

                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (Post $record): string => $record->typeLabel())
                    ->color(fn (Post $record): string => $record->typeColor()),

                TextColumn::make('category_id')
                    ->label('Kategori')
                    ->state(fn (Post $record): ?string => $record->category?->t('name'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Post $record): string => $record->statusLabel())
                    ->color(fn (Post $record): string => $record->statusColor()),

                TextColumn::make('published_at')
                    ->label('Tanggal terbit')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-'),

                TextColumn::make('author_name')
                    ->label('Penulis')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->paginationPageOptions([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->filters([
                SelectFilter::make('type')
                    ->label('Tipe')
                    ->options(Post::TYPE_LABELS),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        Post::STATUS_DRAFT => 'Draf',
                        Post::STATUS_PUBLISHED => 'Terbit',
                        'scheduled' => 'Terjadwal',
                    ])
                    ->query(function (Builder $query, array $data): void {
                        $nilai = $data['value'] ?? null;

                        if ($nilai === Post::STATUS_DRAFT) {
                            $query->where('status', Post::STATUS_DRAFT);
                        } elseif ($nilai === Post::STATUS_PUBLISHED) {
                            $query->published();
                        } elseif ($nilai === 'scheduled') {
                            $query->where('status', Post::STATUS_PUBLISHED)
                                ->where('published_at', '>', now());
                        }
                    }),

                SelectFilter::make('category_id')
                    ->label('Kategori')
                    ->options(fn (): array => Category::query()->ordered()->get()
                        ->mapWithKeys(fn (Category $category): array => [$category->id => $category->t('name') ?: $category->slug])
                        ->all()),

                TrashedFilter::make()
                    ->label('Sampah')
                    ->placeholder('Tanpa sampah')
                    ->trueLabel('Dengan sampah')
                    ->falseLabel('Hanya sampah'),
            ])
            ->recordActions([
                Action::make('pratinjau')
                    ->label('Pratinjau')
                    ->icon(Heroicon::OutlinedEye)
                    ->iconButton()
                    ->color('gray')
                    ->tooltip('Pratinjau di website (hanya terlihat admin)')
                    ->url(fn (Post $record): string => $record->previewUrl(), shouldOpenInNewTab: true),

                EditAction::make(),

                DeleteAction::make(),

                RestoreAction::make(),

                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedNewspaper)
            ->emptyStateHeading('Belum ada tulisan')
            ->emptyStateDescription('Tambahkan artikel atau blog pertama lewat tombol di bawah ini.')
            ->emptyStateActions([
                CreateAction::make()
                    ->label('Tambah tulisan')
                    ->icon(Heroicon::OutlinedPlus),
            ]);
    }
}
