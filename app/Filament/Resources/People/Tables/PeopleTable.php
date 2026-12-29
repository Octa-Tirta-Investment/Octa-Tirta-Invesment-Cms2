<?php

namespace App\Filament\Resources\People\Tables;

use App\Filament\Resources\People\PersonResource;
use App\Models\Person;
use App\Models\PersonPlacement;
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
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class PeopleTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photo_path')
                    ->label('Foto')
                    ->disk(Media::diskName())
                    ->circular()
                    ->imageSize(48)
                    ->checkFileExistence(false),

                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('education')
                    ->label('Pendidikan')
                    ->formatStateUsing(fn (mixed $state): ?string => is_array($state)
                        ? ($state['id'] ?? $state['en'] ?? null)
                        : $state)
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('placements.group')
                    ->label('Dipakai di')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => PersonPlacement::GROUP_LABELS[$state] ?? $state),
            ])
            ->defaultSort('name')
            ->filters([
                TrashedFilter::make()
                    ->label('Sampah')
                    ->placeholder('Tanpa sampah')
                    ->trueLabel('Dengan sampah')
                    ->falseLabel('Hanya sampah'),
            ])
            ->recordActions([
                EditAction::make(),

                DeleteAction::make()
                    ->successNotification(null)
                    ->action(function (Person $record, Action $action): void {
                        if (! PersonResource::hapusAman($record)) {
                            $action->failure();
                        }
                    }),

                RestoreAction::make(),

                ForceDeleteAction::make()
                    ->successNotification(null)
                    ->action(function (Person $record, Action $action): void {
                        if (! PersonResource::hapusPermanenAman($record)) {
                            $action->failure();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->deselectRecordsAfterCompletion()
                        ->successNotification(null)
                        ->action(function (Collection $records): void {
                            $dihapus = 0;
                            $dilewati = [];

                            foreach ($records as $person) {
                                /** @var Person $person */
                                if (PersonResource::deleteGuardMessage($person) !== null) {
                                    $dilewati[] = $person->name;

                                    continue;
                                }

                                $person->delete();
                                $dihapus++;
                            }

                            if ($dihapus > 0) {
                                Notification::make()->title("{$dihapus} orang dipindah ke Sampah")->success()->send();
                            }

                            if ($dilewati !== []) {
                                Notification::make()
                                    ->title('Sebagian orang tidak bisa dihapus')
                                    ->body('Masih punya posisi: '.implode(', ', $dilewati).'. Hapus posisinya dulu lewat menu Manajemen, Tim Ahli, atau Bersertifikat.')
                                    ->danger()
                                    ->persistent()
                                    ->send();
                            }
                        }),

                    RestoreBulkAction::make(),

                    ForceDeleteBulkAction::make()
                        ->deselectRecordsAfterCompletion()
                        ->successNotification(null)
                        ->action(function (Collection $records): void {
                            $dihapus = 0;
                            $dilewati = [];

                            foreach ($records as $person) {
                                /** @var Person $person */
                                if (PersonResource::deleteGuardMessage($person) !== null) {
                                    $dilewati[] = $person->name;

                                    continue;
                                }

                                $person->forceDelete();
                                $dihapus++;
                            }

                            if ($dihapus > 0) {
                                Notification::make()->title("{$dihapus} orang dihapus permanen")->success()->send();
                            }

                            if ($dilewati !== []) {
                                Notification::make()
                                    ->title('Sebagian orang tidak bisa dihapus permanen')
                                    ->body('Masih punya posisi: '.implode(', ', $dilewati).'. Hapus posisinya dulu lewat menu Manajemen, Tim Ahli, atau Bersertifikat.')
                                    ->danger()
                                    ->persistent()
                                    ->send();
                            }
                        }),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedUsers)
            ->emptyStateHeading('Belum ada data orang')
            ->emptyStateDescription('Tambahkan orang pertama lewat tombol di bawah ini.')
            ->emptyStateActions([
                CreateAction::make()
                    ->label('Tambah orang')
                    ->icon(Heroicon::OutlinedPlus),
            ]);
    }
}
