<?php

namespace App\Filament\Resources\Placements\Tables;

use App\Filament\Resources\Placements\Schemas\PlacementForm;
use App\Models\PersonPlacement;
use App\Support\Media;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PlacementTable
{
    public static function configure(Table $table, string $group): Table
    {
        return $table
            ->heading(PersonPlacement::GROUP_LABELS[$group] ?? 'Data')
            ->description('Urutan diatur per tingkat. Pilih filter "Tingkat" dulu untuk mengaktifkan tombol Urutkan (geser baris).')
            ->columns([
                ImageColumn::make('foto')
                    ->label('Foto')
                    ->state(fn (PersonPlacement $record): ?string => $record->photo_override_path ?: $record->person?->photo_path)
                    ->disk(Media::diskName())
                    ->circular()
                    ->imageSize(44)
                    ->checkFileExistence(false),

                TextColumn::make('person.name')
                    ->label('Nama')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('position_title')
                    ->label($group === PersonPlacement::GROUP_EXPERT ? 'Pendidikan / Jabatan' : 'Jabatan')
                    ->state(fn (PersonPlacement $record): ?string => $record->t('position_title', 'id')
                        ?: ($group === PersonPlacement::GROUP_EXPERT ? $record->person?->t('education', 'id') : null))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('level')
                    ->label('Tingkat')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => "Tingkat {$state}"),

                ToggleColumn::make('is_visible')
                    ->label('Tampil'),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('level')->orderBy('sort_order')->orderBy('id'))
            ->reorderable(
                'sort_order',
                condition: fn ($livewire): bool => filled($livewire->getTableFilterState('level')['value'] ?? null),
            )
            ->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering): Action => $action
                ->button()
                ->label($isReordering ? 'Selesai mengurutkan' : 'Urutkan')
                ->icon($isReordering ? Heroicon::OutlinedCheck : Heroicon::OutlinedArrowsUpDown)
                ->color($isReordering ? 'primary' : 'gray'))
            ->afterReordering(function (): void {
                Notification::make()
                    ->title('Urutan disimpan')
                    ->success()
                    ->send();
            })
            ->filters([
                TrashedFilter::make()
                    ->label('Sampah')
                    ->placeholder('Tanpa sampah')
                    ->trueLabel('Dengan sampah')
                    ->falseLabel('Hanya sampah'),

                SelectFilter::make('level')
                    ->label('Tingkat')
                    ->options(PlacementForm::levelOptions())
                    ->placeholder('Semua tingkat'),
            ])
            ->recordActions([
                Action::make('naik')
                    ->label('Naik')
                    ->icon(Heroicon::OutlinedArrowUp)
                    ->iconButton()
                    ->color('gray')
                    ->disabled(fn (PersonPlacement $record): bool => ! $record->canMoveUp())
                    ->action(function (Action $action, PersonPlacement $record): void {
                        $record->moveUp() ? $action->success() : $action->failure();
                    })
                    ->successNotificationTitle('Posisi naik di tingkat yang sama'),

                Action::make('turun')
                    ->label('Turun')
                    ->icon(Heroicon::OutlinedArrowDown)
                    ->iconButton()
                    ->color('gray')
                    ->disabled(fn (PersonPlacement $record): bool => ! $record->canMoveDown())
                    ->action(function (Action $action, PersonPlacement $record): void {
                        $record->moveDown() ? $action->success() : $action->failure();
                    })
                    ->successNotificationTitle('Posisi turun di tingkat yang sama'),

                Action::make('naik_tingkat')
                    ->label('Naik tingkat')
                    ->icon(Heroicon::OutlinedChevronDoubleUp)
                    ->iconButton()
                    ->color('gray')
                    ->disabled(fn (PersonPlacement $record): bool => ! $record->canMoveLevelUp())
                    ->action(function (Action $action, PersonPlacement $record): void {
                        $record->moveLevelUp() ? $action->success() : $action->failure();
                    })
                    ->successNotificationTitle('Naik ke tingkat atasnya (urutan terakhir)'),

                Action::make('turun_tingkat')
                    ->label('Turun tingkat')
                    ->icon(Heroicon::OutlinedChevronDoubleDown)
                    ->iconButton()
                    ->color('gray')
                    ->disabled(fn (PersonPlacement $record): bool => ! $record->canMoveLevelDown())
                    ->action(function (Action $action, PersonPlacement $record): void {
                        $record->moveLevelDown() ? $action->success() : $action->failure();
                    })
                    ->successNotificationTitle('Turun ke tingkat bawahnya (urutan terakhir)'),

                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->emptyStateIcon(Heroicon::OutlinedUsers)
            ->emptyStateHeading('Belum ada data')
            ->emptyStateDescription('Tambahkan orang pertama lewat tombol di bawah ini.')
            ->emptyStateActions([
                Action::make('tambah')
                    ->label('Tambah orang')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(fn ($livewire) => $livewire->getResource()::getUrl('create')),
            ]);
    }
}
