<?php

namespace App\Filament\Resources\ManagementPlacements;

use App\Filament\Resources\ManagementPlacements\Pages\CreatePlacement;
use App\Filament\Resources\ManagementPlacements\Pages\EditPlacement;
use App\Filament\Resources\ManagementPlacements\Pages\ListPlacements;
use App\Filament\Resources\Placements\BasePlacementResource;
use App\Filament\Resources\Placements\Schemas\PlacementForm;
use App\Filament\Resources\Placements\Tables\PlacementTable;
use App\Models\PersonPlacement;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ManagementPlacementResource extends BasePlacementResource
{
    protected static ?string $slug = 'manajemen';

    protected static ?string $modelLabel = 'Manajemen';

    protected static ?string $pluralModelLabel = 'Manajemen';

    protected static ?string $navigationLabel = 'Manajemen';

    protected static string|UnitEnum|null $navigationGroup = 'Perusahaan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?int $navigationSort = 2;

    public static function group(): string
    {
        return PersonPlacement::GROUP_MANAGEMENT;
    }

    public static function form(Schema $schema): Schema
    {
        return PlacementForm::configure($schema, static::group());
    }

    public static function table(Table $table): Table
    {
        return PlacementTable::configure($table, static::group());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlacements::route('/'),
            'create' => CreatePlacement::route('/create'),
            'edit' => EditPlacement::route('/{record}/edit'),
        ];
    }
}
