<?php

namespace App\Filament\Resources\CmsRouteResource\Pages;

use App\Filament\Resources\CmsRouteResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCmsRoutes extends ListRecords
{
    protected static string $resource = CmsRouteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
