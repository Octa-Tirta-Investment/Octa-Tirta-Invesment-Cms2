<?php

namespace App\Filament\Resources\People;

use App\Filament\Resources\People\Pages\CreatePerson;
use App\Filament\Resources\People\Pages\EditPerson;
use App\Filament\Resources\People\Pages\ListPeople;
use App\Filament\Resources\People\Schemas\PersonForm;
use App\Filament\Resources\People\Tables\PeopleTable;
use App\Models\Person;
use App\Models\PersonPlacement;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class PersonResource extends Resource
{
    protected static ?string $model = Person::class;

    protected static ?string $slug = 'data-orang';

    protected static ?string $modelLabel = 'Orang';

    protected static ?string $pluralModelLabel = 'Data Orang';

    protected static ?string $navigationLabel = 'Data Orang';

    protected static string|UnitEnum|null $navigationGroup = 'Perusahaan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('placements');
    }

    public static function form(Schema $schema): Schema
    {
        return PersonForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PeopleTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPeople::route('/'),
            'create' => CreatePerson::route('/create'),
            'edit' => EditPerson::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    /**
     * Pesan penghalang hapus: orang yang masih punya posisi (Manajemen, Tim Ahli,
     * atau Bersertifikat) tidak boleh dihapus. Null artinya boleh dihapus.
     */
    public static function deleteGuardMessage(Person $person): ?string
    {
        $bagian = $person->placements()
            ->pluck('group')
            ->map(fn (string $group): string => PersonPlacement::GROUP_LABELS[$group] ?? $group)
            ->unique()
            ->implode(', ');

        if ($bagian === '') {
            return null;
        }

        return "{$person->name} masih punya posisi di {$bagian}. Hapus posisinya dulu lewat menu tersebut, baru orang ini bisa dihapus.";
    }

    /**
     * Hapus (masuk Sampah) dengan penjagaan. Mengembalikan true kalau terhapus.
     */
    public static function hapusAman(Person $person): bool
    {
        if ($pesan = static::deleteGuardMessage($person)) {
            Notification::make()
                ->title('Orang ini belum bisa dihapus')
                ->body($pesan)
                ->danger()
                ->persistent()
                ->send();

            return false;
        }

        $person->delete();

        Notification::make()
            ->title('Orang dipindah ke Sampah')
            ->success()
            ->send();

        return true;
    }

    /**
     * Hapus permanen dengan penjagaan. Mengembalikan true kalau terhapus.
     */
    public static function hapusPermanenAman(Person $person): bool
    {
        if ($pesan = static::deleteGuardMessage($person)) {
            Notification::make()
                ->title('Orang ini belum bisa dihapus permanen')
                ->body($pesan)
                ->danger()
                ->persistent()
                ->send();

            return false;
        }

        $person->forceDelete();

        Notification::make()
            ->title('Orang dihapus permanen')
            ->success()
            ->send();

        return true;
    }
}
