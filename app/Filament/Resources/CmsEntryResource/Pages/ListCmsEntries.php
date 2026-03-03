<?php

namespace App\Filament\Resources\CmsEntryResource\Pages;

use App\Filament\Resources\CmsEntryResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCmsEntries extends ListRecords
{
    protected static string $resource = CmsEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
