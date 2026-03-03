<?php

namespace App\Filament\Resources\CmsFieldResource\Pages;

use App\Filament\Resources\CmsFieldResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCmsFields extends ListRecords
{
    protected static string $resource = CmsFieldResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
