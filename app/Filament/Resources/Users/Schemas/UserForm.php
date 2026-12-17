<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data pengguna')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama')
                            ->required()
                            ->maxLength(100)
                            ->validationMessages([
                                'required' => 'Nama wajib diisi.',
                                'max' => 'Nama maksimal 100 huruf.',
                            ]),

                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(150)
                            ->unique(ignoreRecord: true)
                            ->validationMessages([
                                'required' => 'Email wajib diisi.',
                                'email' => 'Format email tidak valid.',
                                'max' => 'Email maksimal 150 huruf.',
                                'unique' => 'Email ini sudah dipakai pengguna lain.',
                            ]),

                        Grid::make(2)
                            ->schema([
                                Select::make('role')
                                    ->label('Peran')
                                    ->options(User::ROLE_LABELS)
                                    ->default(User::ROLE_EDITOR)
                                    ->required()
                                    ->selectablePlaceholder(false)
                                    ->native(false)
                                    ->helperText('Super Admin bisa membuka semua menu termasuk Pengguna dan Pengaturan. Editor hanya mengelola konten.')
                                    ->rule(fn (Get $get, ?User $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                        if (! $record instanceof User || ! $record->isLastActiveSuperAdmin()) {
                                            return;
                                        }

                                        if ($value !== User::ROLE_SUPER_ADMIN) {
                                            $fail('Super Admin aktif terakhir tidak bisa diturunkan menjadi Editor. Tambahkan Super Admin aktif lain dulu.');
                                        }
                                    })
                                    ->validationMessages(['required' => 'Peran wajib dipilih.']),

                                Toggle::make('is_active')
                                    ->label('Aktif')
                                    ->default(true)
                                    ->helperText('Matikan untuk mencabut akses masuk tanpa menghapus akun.')
                                    ->rule(fn (Get $get, ?User $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                        if (! $record instanceof User || ! $record->isLastActiveSuperAdmin()) {
                                            return;
                                        }

                                        if (! (bool) $value) {
                                            $fail('Super Admin aktif terakhir tidak bisa dinonaktifkan. Tambahkan Super Admin aktif lain dulu.');
                                        }
                                    }),
                            ]),

                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->rule(Password::min(8))
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText(fn (string $operation): string => $operation === 'create'
                                ? 'Minimal 8 karakter. Berikan password sementara ke pengguna.'
                                : 'Kosongkan bila tidak ingin mengganti password.')
                            ->validationMessages([
                                'required' => 'Password wajib diisi saat menambah pengguna.',
                                'min' => 'Password minimal 8 karakter.',
                            ]),
                    ]),
            ]);
    }
}
