<?php

namespace App\Filament\Resources\Partners\Tables;

use App\Models\Partner;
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
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class PartnersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('logo_path')
                    ->label('Logo')
                    ->disk(Media::diskName())
                    ->imageHeight(40)
                    ->imageWidth(110)
                    ->extraImgAttributes(['style' => 'object-fit: contain;'])
                    ->checkFileExistence(false),

                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->wrap(),

                ToggleColumn::make('is_visible')
                    ->label('Tampil')
                    ->disabled(fn (Partner $record): bool => $record->trashed()),
            ])
            ->defaultSort('sort_order')
            // 12 mitra muat satu halaman; paginasi tetap ada kalau mitra makin banyak.
            ->paginationPageOptions([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->reorderable('sort_order')
            ->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering): Action => $action
                ->button()
                ->label($isReordering ? 'Selesai mengurutkan' : 'Urutkan')
                ->icon($isReordering ? Heroicon::OutlinedCheck : Heroicon::OutlinedArrowsUpDown)
                ->color($isReordering ? 'primary' : 'gray'))
            ->afterReordering(function (): void {
                Notification::make()
                    ->title('Urutan mitra disimpan')
                    ->success()
                    ->send();
            })
            ->filters([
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
                    ->disabled(fn (Partner $record): bool => $record->trashed() || ! $record->canMoveUp())
                    ->action(function (Action $action, Partner $record): void {
                        $record->moveUp() ? $action->success() : $action->failure();
                    })
                    ->successNotificationTitle('Mitra naik satu posisi'),

                Action::make('turun')
                    ->label('Turun')
                    ->icon(Heroicon::OutlinedArrowDown)
                    ->iconButton()
                    ->color('gray')
                    ->disabled(fn (Partner $record): bool => $record->trashed() || ! $record->canMoveDown())
                    ->action(function (Action $action, Partner $record): void {
                        $record->moveDown() ? $action->success() : $action->failure();
                    })
                    ->successNotificationTitle('Mitra turun satu posisi'),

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
            ->emptyStateIcon(Heroicon::OutlinedBuildingOffice2)
            ->emptyStateHeading('Belum ada mitra')
            ->emptyStateDescription('Tambahkan mitra pertama lewat tombol di bawah ini.')
            ->emptyStateActions([
                CreateAction::make()
                    ->label('Tambah mitra')
                    ->icon(Heroicon::OutlinedPlus),
            ]);
    }
}
