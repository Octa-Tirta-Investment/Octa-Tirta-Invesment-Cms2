<?php

namespace App\Filament\Resources\Certificates\Tables;

use App\Models\Certificate;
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

class CertificatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Gambar')
                    ->disk(Media::diskName())
                    ->imageHeight(44)
                    ->imageWidth(70)
                    ->extraImgAttributes(['style' => 'object-fit: contain;'])
                    ->checkFileExistence(false),

                TextColumn::make('title')
                    ->label('Judul')
                    ->state(fn (Certificate $record): ?string => $record->t('title', 'id'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->searchable(),

                TextColumn::make('person.name')
                    ->label('Pemilik')
                    ->placeholder('-'),

                ToggleColumn::make('is_visible')
                    ->label('Tampil')
                    ->disabled(fn (Certificate $record): bool => $record->trashed()),
            ])
            ->defaultSort('sort_order')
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
                    ->title('Urutan sertifikat disimpan')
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
                    ->disabled(fn (Certificate $record): bool => $record->trashed() || ! $record->canMoveUp())
                    ->action(function (Action $action, Certificate $record): void {
                        $record->moveUp() ? $action->success() : $action->failure();
                    })
                    ->successNotificationTitle('Sertifikat naik satu posisi'),

                Action::make('turun')
                    ->label('Turun')
                    ->icon(Heroicon::OutlinedArrowDown)
                    ->iconButton()
                    ->color('gray')
                    ->disabled(fn (Certificate $record): bool => $record->trashed() || ! $record->canMoveDown())
                    ->action(function (Action $action, Certificate $record): void {
                        $record->moveDown() ? $action->success() : $action->failure();
                    })
                    ->successNotificationTitle('Sertifikat turun satu posisi'),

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
            ->emptyStateIcon(Heroicon::OutlinedDocumentCheck)
            ->emptyStateHeading('Belum ada sertifikat')
            ->emptyStateDescription('Tambahkan sertifikat pertama lewat tombol di bawah ini.')
            ->emptyStateActions([
                CreateAction::make()
                    ->label('Tambah sertifikat')
                    ->icon(Heroicon::OutlinedPlus),
            ]);
    }
}
