<?php

namespace App\Filament\Resources\CertifiedPlacements;

use App\Filament\Resources\CertifiedPlacements\Pages\CreatePlacement;
use App\Filament\Resources\CertifiedPlacements\Pages\EditPlacement;
use App\Filament\Resources\CertifiedPlacements\Pages\ListPlacements;
use App\Filament\Resources\Placements\BasePlacementResource;
use App\Filament\Resources\Placements\Schemas\PlacementForm;
use App\Filament\Resources\Placements\Tables\PlacementTable;
use App\Models\PersonPlacement;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class CertifiedPlacementResource extends BasePlacementResource
{
    protected static ?string $slug = 'bersertifikat';

    protected static ?string $modelLabel = 'Bersertifikat';

    protected static ?string $pluralModelLabel = 'Bersertifikat';

    protected static ?string $navigationLabel = 'Bersertifikat';

    protected static string|UnitEnum|null $navigationGroup = 'Perusahaan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static ?int $navigationSort = 3;

    public static function group(): string
    {
        return PersonPlacement::GROUP_CERTIFIED;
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
