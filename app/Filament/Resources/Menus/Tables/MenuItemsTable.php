<?php

namespace App\Filament\Resources\Menus\Tables;

use App\Models\MenuItem;
use App\Support\Urls;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MenuItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')
                    ->label('Label')
                    ->state(fn (MenuItem $record): ?string => $record->t('label', 'id'))
                    ->description(fn (MenuItem $record): ?string => filled($record->t('label', 'en')) && $record->t('label', 'en') !== $record->t('label', 'id') ? $record->t('label', 'en') : null)
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $query) use ($search): void {
                            $query->where('label->id', 'like', "%{$search}%")
                                ->orWhere('label->en', 'like', "%{$search}%");
                        });
                    })
                    ->wrap(),

                TextColumn::make('location')
                    ->label('Lokasi')
                    ->badge()
                    ->formatStateUsing(fn (MenuItem $record): string => $record->locationLabel())
                    ->color(fn (MenuItem $record): string => $record->location === MenuItem::LOCATION_HEADER ? 'primary' : 'gray'),

                TextColumn::make('parent_id')
                    ->label('Induk')
                    ->state(fn (MenuItem $record): ?string => $record->parent?->t('label'))
                    ->placeholder('Menu utama'),

                TextColumn::make('url')
                    ->label('Tautan')
                    ->state(fn (MenuItem $record): ?string => $record->page ? Urls::pagePath($record->page) : $record->url)
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->alignCenter()
                    ->width('70px'),

                ToggleColumn::make('is_visible')
                    ->label('Tampil'),
            ])
            // Header lebih dulu, lalu Footer; dalam satu lokasi urut sort_order.
            ->defaultSort(function (Builder $query): Builder {
                $kolomLokasi = $query->getQuery()->getGrammar()->wrap($query->qualifyColumn('location'));

                return $query
                    ->orderByRaw("case when {$kolomLokasi} = ? then 0 else 1 end", [MenuItem::LOCATION_HEADER])
                    ->orderBy('sort_order')
                    ->orderBy('id');
            })
            ->paginationPageOptions([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->reorderable(
                'sort_order',
                condition: fn ($livewire): bool => filled($livewire->getTableFilterState('location')['value'] ?? null)
                    && filled($livewire->getTableFilterState('induk')['value'] ?? null),
            )
            ->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering): Action => $action
                ->button()
                ->label($isReordering ? 'Selesai mengurutkan' : 'Urutkan')
                ->icon($isReordering ? Heroicon::OutlinedCheck : Heroicon::OutlinedArrowsUpDown)
                ->color($isReordering ? 'primary' : 'gray'))
            ->afterReordering(function (): void {
                Notification::make()
                    ->title('Urutan menu disimpan')
                    ->success()
                    ->send();
            })
            ->filters([
                TrashedFilter::make()
                    ->label('Sampah')
                    ->placeholder('Tanpa sampah')
                    ->trueLabel('Dengan sampah')
                    ->falseLabel('Hanya sampah'),

                SelectFilter::make('location')
                    ->label('Lokasi')
                    ->options(MenuItem::LOCATION_LABELS)
                    ->placeholder('Semua lokasi'),

                SelectFilter::make('induk')
                    ->label('Kedudukan')
                    ->options(fn (): array => ['utama' => 'Menu utama'] + MenuItem::query()
                        ->whereNull('parent_id')
                        ->ordered()
                        ->get()
                        ->mapWithKeys(fn (MenuItem $parent): array => [
                            $parent->id => 'Submenu dari: '.($parent->t('label') ?? 'Menu #'.$parent->id).' ('.$parent->locationLabel().')',
                        ])
                        ->all())
                    ->placeholder('Semua kedudukan')
                    ->query(function (Builder $query, array $data): void {
                        $nilai = $data['value'] ?? null;

                        if ($nilai === 'utama') {
                            $query->whereNull('parent_id');
                        } elseif (filled($nilai)) {
                            $query->where('parent_id', $nilai);
                        }
                    }),
            ])
            ->recordActions([
                Action::make('naik')
                    ->label('Naik')
                    ->icon(Heroicon::OutlinedArrowUp)
                    ->iconButton()
                    ->color('gray')
                    ->disabled(fn (MenuItem $record): bool => ! $record->canMoveUp())
                    ->action(function (Action $action, MenuItem $record): void {
                        $record->moveUp() ? $action->success() : $action->failure();
                    })
                    ->successNotificationTitle('Urutan menu naik'),

                Action::make('turun')
                    ->label('Turun')
                    ->icon(Heroicon::OutlinedArrowDown)
                    ->iconButton()
                    ->color('gray')
                    ->disabled(fn (MenuItem $record): bool => ! $record->canMoveDown())
                    ->action(function (Action $action, MenuItem $record): void {
                        $record->moveDown() ? $action->success() : $action->failure();
                    })
                    ->successNotificationTitle('Urutan menu turun'),

                EditAction::make(),

                DeleteAction::make()
                    ->modalDescription(fn (MenuItem $record): string => $record->hasChildren()
                        ? 'Menu ini punya submenu. Menghapusnya ikut memindahkan semua submenunya ke Sampah.'
                        : 'Menu yang dihapus masuk Sampah dan tidak tampil lagi di website.')
                    ->successNotificationTitle('Menu dihapus (masuk Sampah)'),

                RestoreAction::make()
                    ->label('Pulihkan'),

                ForceDeleteAction::make()
                    ->label('Hapus permanen'),
            ])
            ->emptyStateIcon(Heroicon::OutlinedQueueList)
            ->emptyStateHeading('Belum ada menu')
            ->emptyStateDescription('Tambahkan menu header atau footer lewat tombol di bawah ini.')
            ->emptyStateActions([
                CreateAction::make()
                    ->label('Tambah menu')
                    ->icon(Heroicon::OutlinedPlus),
            ]);
    }
}
