<?php

namespace App\Filament\Resources\ActivityLogs\Tables;

use App\Models\ActivityLog;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ActivityLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label('Pengguna')
                    ->placeholder('Sistem')
                    ->wrap(),

                TextColumn::make('action')
                    ->label('Aksi')
                    ->badge()
                    ->state(fn (ActivityLog $record): string => $record->actionLabel())
                    ->color(fn (ActivityLog $record): string => $record->actionColor()),

                TextColumn::make('subject_type')
                    ->label('Modul')
                    ->badge()
                    ->state(fn (ActivityLog $record): string => $record->moduleLabel())
                    ->color('gray'),

                TextColumn::make('subject_id')
                    ->label('Data')
                    ->state(fn (ActivityLog $record): string => $record->subjectTitle())
                    ->wrap(),

                TextColumn::make('changes')
                    ->label('Perubahan')
                    ->state(fn (ActivityLog $record): string => $record->changesSummary())
                    ->wrap(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginationPageOptions([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->filters([
                SelectFilter::make('action')
                    ->label('Aksi')
                    ->options(ActivityLog::ACTION_LABELS)
                    ->placeholder('Semua aksi'),

                SelectFilter::make('subject_type')
                    ->label('Modul')
                    ->options(ActivityLog::MODULE_LABELS)
                    ->placeholder('Semua modul'),
            ])
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentList)
            ->emptyStateHeading('Belum ada aktivitas')
            ->emptyStateDescription('Perubahan yang dilakukan admin akan tercatat di sini.');
    }
}
