<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Models\MenuItem;
use App\Models\Page;
use App\Support\Urls;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Judul')
                    ->state(fn (Page $record): ?string => $record->t('title', 'id'))
                    ->description(fn (Page $record): ?string => filled($record->t('title', 'en')) && $record->t('title', 'en') !== $record->t('title', 'id') ? $record->t('title', 'en') : null)
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $query) use ($search): void {
                            $query->where('title->id', 'like', "%{$search}%")
                                ->orWhere('title->en', 'like', "%{$search}%");
                        });
                    })
                    ->wrap(),

                TextColumn::make('slug')
                    ->label('Alamat halaman')
                    ->state(fn (Page $record): string => Urls::pagePath($record))
                    ->copyable()
                    ->copyMessage('Alamat disalin')
                    ->fontFamily('mono')
                    ->wrap(),

                TextColumn::make('sections_count')
                    ->label('Bagian')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('menu')
                    ->label('Di menu')
                    ->badge()
                    ->state(function (Page $record): string {
                        $lokasi = $record->menuItems
                            ->where('is_visible', true)
                            ->pluck('location')
                            ->unique()
                            ->map(fn (string $lokasi): string => MenuItem::LOCATION_LABELS[$lokasi] ?? $lokasi)
                            ->values()
                            ->all();

                        return $lokasi === [] ? 'Tidak di menu' : implode(', ', $lokasi);
                    })
                    ->color(fn (string $state): string => $state === 'Tidak di menu' ? 'gray' : 'success'),

                ToggleColumn::make('is_published')
                    ->label('Terbit'),

                TextColumn::make('updated_at')
                    ->label('Terakhir diubah')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort(function (Builder $query): Builder {
                $kolomKey = $query->getQuery()->getGrammar()->wrap($query->qualifyColumn('key'));

                return $query
                    ->orderByRaw("case when {$kolomKey} is null then 1 else 0 end")
                    ->orderBy('id');
            })
            ->filters([
                SelectFilter::make('is_published')
                    ->label('Status')
                    ->options([1 => 'Terbit', 0 => 'Draf (tidak terbit)'])
                    ->placeholder('Semua status'),

                TrashedFilter::make()
                    ->label('Sampah')
                    ->placeholder('Tanpa sampah')
                    ->trueLabel('Dengan sampah')
                    ->falseLabel('Hanya sampah'),
            ])
            ->recordActions([
                EditAction::make(),

                Action::make('lihat')
                    ->label('Lihat di website')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->iconButton()
                    ->color('gray')
                    ->tooltip('Lihat di website')
                    ->url(fn (Page $record): string => $record->url(), shouldOpenInNewTab: true)
                    ->visible(fn (Page $record): bool => $record->is_published && ! $record->trashed()),

                DeleteAction::make()
                    ->visible(fn (Page $record): bool => ! $record->isFixed())
                    ->modalDescription('Halaman yang dihapus masuk Sampah dan tidak bisa dibuka pengunjung. Menu yang menunjuk ke halaman ini kehilangan tautannya.')
                    ->successNotificationTitle('Halaman dihapus (masuk Sampah)'),

                RestoreAction::make(),

                ForceDeleteAction::make()
                    ->visible(fn (Page $record): bool => ! $record->isFixed()),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->withCount('sections')
                ->with(['menuItems' => fn ($menu) => $menu->where('is_visible', true)]))
            ->emptyStateIcon(Heroicon::OutlinedDocumentText)
            ->emptyStateHeading('Belum ada halaman')
            ->emptyStateDescription('Tambahkan halaman baru lewat tombol di bawah ini.')
            ->emptyStateActions([
                CreateAction::make()
                    ->label('Tambah halaman')
                    ->icon(Heroicon::OutlinedPlus),
            ]);
    }
}
