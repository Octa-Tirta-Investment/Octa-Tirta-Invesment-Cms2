<?php

namespace App\Filament\Resources\Placements;

use App\Models\PersonPlacement;
use Filament\Resources\Resource;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Induk bersama tiga menu penempatan orang (Manajemen, Tim Ahli, Bersertifikat).
 * Semua memakai tabel person_placements dan dibedakan oleh kolom "group".
 */
abstract class BasePlacementResource extends Resource
{
    protected static ?string $model = PersonPlacement::class;

    /**
     * Nilai kolom person_placements.group untuk resource ini.
     */
    abstract public static function group(): string;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('group', static::group())->with('person');
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    /**
     * Judul data di modal/notifikasi memakai nama orangnya.
     */
    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        if ($record instanceof PersonPlacement) {
            return $record->person?->name ?? static::getModelLabel();
        }

        return static::getModelLabel();
    }
}
