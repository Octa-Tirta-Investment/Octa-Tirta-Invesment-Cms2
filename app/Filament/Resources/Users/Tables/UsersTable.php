<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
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

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable()
                    ->wrap(),

                TextColumn::make('role')
                    ->label('Peran')
                    ->badge()
                    ->state(fn (User $record): string => $record->roleLabel())
                    ->color(fn (User $record): string => $record->isSuperAdmin() ? 'primary' : 'gray'),

                ToggleColumn::make('is_active')
                    ->label('Aktif')
                    ->disabled(fn (User $record): bool => $record->trashed() || $record->isLastActiveSuperAdmin()),

                TextColumn::make('last_login_at')
                    ->label('Login terakhir')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->defaultSort('name')
            ->filters([
                TrashedFilter::make()
                    ->label('Sampah')
                    ->placeholder('Tanpa sampah')
                    ->trueLabel('Dengan sampah')
                    ->falseLabel('Hanya sampah'),

                SelectFilter::make('role')
                    ->label('Peran')
                    ->options(User::ROLE_LABELS)
                    ->placeholder('Semua peran'),

                SelectFilter::make('is_active')
                    ->label('Status')
                    ->options(['1' => 'Aktif', '0' => 'Nonaktif'])
                    ->placeholder('Semua status')
                    ->query(function ($query, array $data): void {
                        if (($data['value'] ?? '') !== '') {
                            $query->where('is_active', (bool) $data['value']);
                        }
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Ubah'),

                DeleteAction::make()
                    ->label('Hapus')
                    ->modalHeading('Hapus pengguna')
                    ->modalDescription('Akun yang dihapus masuk Sampah dan tidak bisa masuk lagi ke panel admin. Bisa dipulihkan dari filter Sampah.')
                    ->disabled(fn (User $record): bool => $record->isLastActiveSuperAdmin())
                    ->action(function (User $record): void {
                        if ($record->isLastActiveSuperAdmin()) {
                            Notification::make()
                                ->title('Pengguna tidak bisa dihapus')
                                ->body('Super Admin aktif terakhir tidak bisa dihapus. Tambahkan Super Admin aktif lain dulu.')
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->delete();

                        Notification::make()
                            ->title('Pengguna dihapus (masuk Sampah)')
                            ->success()
                            ->send();
                    }),

                RestoreAction::make()
                    ->label('Pulihkan'),

                ForceDeleteAction::make()
                    ->label('Hapus permanen')
                    ->disabled(fn (User $record): bool => $record->isLastActiveSuperAdmin()),
            ])
            ->emptyStateIcon(Heroicon::OutlinedUsers)
            ->emptyStateHeading('Belum ada pengguna')
            ->emptyStateDescription('Tambahkan akun Super Admin atau Editor lewat tombol di bawah ini.')
            ->emptyStateActions([
                CreateAction::make()
                    ->label('Tambah pengguna')
                    ->icon(Heroicon::OutlinedPlus),
            ]);
    }
}
