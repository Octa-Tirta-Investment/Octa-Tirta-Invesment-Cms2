<?php

namespace App\Filament\Resources\CertifiedPlacements\Pages;

use App\Filament\Resources\CertifiedPlacements\CertifiedPlacementResource;
use App\Filament\Resources\Placements\Pages\BaseListPlacements;

class ListPlacements extends BaseListPlacements
{
    protected static string $resource = CertifiedPlacementResource::class;
}
