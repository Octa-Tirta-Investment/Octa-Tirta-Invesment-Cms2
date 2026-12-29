<?php

namespace App\Filament\Resources\Services\Tables;

use App\Models\Service;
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

class ServicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Gambar')
                    ->disk(Media::diskName())
                    ->imageHeight(40)
                    ->imageWidth(70)
                    ->extraImgAttributes(['style' => 'object-fit: cover;'])
                    ->checkFileExistence(false)
                    ->placeholder('-'),

                TextColumn::make('title')
                    ->label('Judul')
                    ->state(fn (Service $record): ?string => $record->t('title', 'id'))
                    ->description(fn (Service $record): ?string => filled($record->t('title', 'en')) && $record->t('title', 'en') !== $record->t('title', 'id') ? $record->t('title', 'en') : null)
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $query) use ($search): void {
                            $query->where('title->id', 'like', "%{$search}%")
                                ->orWhere('title->en', 'like', "%{$search}%");
                        });
                    })
                    ->wrap(),

                TextColumn::make('features')
                    ->label('Poin fitur')
                    ->state(fn (Service $record): string => (string) count($record->features ?? []))
                    ->badge()
                    ->color('gray'),

                ToggleColumn::make('is_visible')
                    ->label('Tampil')
                    ->disabled(fn (Service $record): bool => $record->trashed()),

                ToggleColumn::make('show_in_footer')
                    ->label('Footer')
                    ->disabled(fn (Service $record): bool => $record->trashed()),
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
                    ->title('Urutan layanan disimpan')
                    ->success()
                    ->send();
            })
            ->filters([
                SelectFilter::make('is_visible')
                    ->label('Status tampil')
                    ->options([1 => 'Tampil', 0 => 'Disembunyikan'])
                    ->placeholder('Semua'),

                SelectFilter::make('show_in_footer')
                    ->label('Tampil di footer')
                    ->options([1 => 'Ya', 0 => 'Tidak'])
                    ->placeholder('Semua'),

                TrashedFilter::make()
                    ->label('Sampah')
                    ->placeholder('Tanpa sampah')
                    ->trueLabel('Dengan sampah')
                    ->falseLabel('Hanya sampah'),
            ])
            ->recordActions([
                Action::make('naik')
                    ->label('Naik')
                    ->icon(Heroicon::OutlinedArrowUp)
                    ->iconButton()
                    ->color('gray')
                    ->disabled(fn (Service $record): bool => $record->trashed() || ! $record->canMoveUp())
                    ->action(function (Action $action, Service $record): void {
                        $record->moveUp() ? $action->success() : $action->failure();
                    })
                    ->successNotificationTitle('Layanan naik satu posisi'),

                Action::make('turun')
                    ->label('Turun')
                    ->icon(Heroicon::OutlinedArrowDown)
                    ->iconButton()
                    ->color('gray')
                    ->disabled(fn (Service $record): bool => $record->trashed() || ! $record->canMoveDown())
                    ->action(function (Action $action, Service $record): void {
                        $record->moveDown() ? $action->success() : $action->failure();
                    })
                    ->successNotificationTitle('Layanan turun satu posisi'),

                EditAction::make(),
                DeleteAction::make()
                    ->successNotificationTitle('Layanan dihapus (masuk Sampah)'),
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
            ->emptyStateIcon(Heroicon::OutlinedWrenchScrewdriver)
            ->emptyStateHeading('Belum ada layanan')
            ->emptyStateDescription('Tambahkan layanan pertama lewat tombol di bawah ini.')
            ->emptyStateActions([
                CreateAction::make()
                    ->label('Tambah layanan')
                    ->icon(Heroicon::OutlinedPlus),
            ]);
    }
}
