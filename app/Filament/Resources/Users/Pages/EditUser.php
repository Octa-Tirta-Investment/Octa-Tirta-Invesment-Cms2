<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    public function getTitle(): string
    {
        return 'Ubah pengguna';
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->label('Hapus')
                ->modalHeading('Hapus pengguna')
                ->modalDescription('Akun yang dihapus tidak bisa masuk lagi ke panel admin.')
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
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Perubahan pengguna disimpan';
    }
}
