<?php

namespace App\Filament\Resources\Portfolios\Tables;

use App\Models\Portfolio;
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
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PortfoliosTable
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
                    ->placeholder('-'),

                TextColumn::make('title')
                    ->label('Judul')
                    ->state(fn (Portfolio $record): ?string => $record->t('title', 'id'))
                    ->description(fn (Portfolio $record): ?string => filled($record->t('title', 'en')) && $record->t('title', 'en') !== $record->t('title', 'id') ? $record->t('title', 'en') : null)
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $query) use ($search): void {
                            $query->where('title->id', 'like', "%{$search}%")
                                ->orWhere('title->en', 'like', "%{$search}%")
                                ->orWhere('category->id', 'like', "%{$search}%");
                        });
                    })
                    ->wrap(),

                TextColumn::make('category')
                    ->label('Kategori')
                    ->state(fn (Portfolio $record): ?string => $record->t('category'))
                    ->badge()
                    ->color('gray')
                    ->placeholder('-'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Portfolio $record): string => $record->statusLabel())
                    ->color(fn (Portfolio $record): string => $record->statusColor()),

                TextColumn::make('year')
                    ->label('Tahun')
                    ->placeholder('-'),

                ToggleColumn::make('is_featured')
                    ->label('Unggulan')
                    ->disabled(fn (Portfolio $record): bool => $record->trashed()),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering): Action => $action
                ->button()
                ->label($isReordering ? 'Selesai mengurutkan' : 'Urutkan')
                ->icon($isReordering ? Heroicon::OutlinedCheck : Heroicon::OutlinedArrowsUpDown)
                ->color($isReordering ? 'primary' : 'gray'))
            ->afterReordering(function (): void {
                Notification::make()
                    ->title('Urutan proyek disimpan')
                    ->success()
                    ->send();
            })
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(Portfolio::STATUS_LABELS)
                    ->placeholder('Semua status'),

                TrashedFilter::make()
                    ->label('Sampah')
                    ->placeholder('Tanpa sampah')
                    ->trueLabel('Dengan sampah')
                    ->falseLabel('Hanya sampah'),
            ])
            ->recordActions([
                Action::make('lihat')
                    ->label('Lihat di website')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->iconButton()
                    ->color('gray')
                    ->tooltip('Lihat di website')
                    ->url(fn (Portfolio $record): string => $record->url(), shouldOpenInNewTab: true)
                    ->visible(fn (Portfolio $record): bool => $record->status === Portfolio::STATUS_PUBLISHED && ! $record->trashed()),

                Action::make('naik')
                    ->label('Naik')
                    ->icon(Heroicon::OutlinedArrowUp)
                    ->iconButton()
                    ->color('gray')
                    ->disabled(fn (Portfolio $record): bool => $record->trashed() || ! $record->canMoveUp())
                    ->action(function (Action $action, Portfolio $record): void {
                        $record->moveUp() ? $action->success() : $action->failure();
                    })
                    ->successNotificationTitle('Proyek naik satu posisi'),

                Action::make('turun')
                    ->label('Turun')
                    ->icon(Heroicon::OutlinedArrowDown)
                    ->iconButton()
                    ->color('gray')
                    ->disabled(fn (Portfolio $record): bool => $record->trashed() || ! $record->canMoveDown())
                    ->action(function (Action $action, Portfolio $record): void {
                        $record->moveDown() ? $action->success() : $action->failure();
                    })
                    ->successNotificationTitle('Proyek turun satu posisi'),

                EditAction::make(),
                DeleteAction::make()
                    ->modalDescription('Proyek yang dihapus masuk Sampah dan tidak tampil di website maupun halaman detail.')
                    ->successNotificationTitle('Proyek dihapus (masuk Sampah)'),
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
            ->emptyStateIcon(Heroicon::OutlinedBriefcase)
            ->emptyStateHeading('Belum ada proyek')
            ->emptyStateDescription('Tambahkan proyek pertama lewat tombol di bawah ini.')
            ->emptyStateActions([
                CreateAction::make()
                    ->label('Tambah proyek')
                    ->icon(Heroicon::OutlinedPlus),
            ]);
    }
}
