<?php

namespace App\Filament\Resources\CmsEntityResource\Pages;

use App\Filament\Resources\CmsEntityResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCmsEntities extends ListRecords
{
    protected static string $resource = CmsEntityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
