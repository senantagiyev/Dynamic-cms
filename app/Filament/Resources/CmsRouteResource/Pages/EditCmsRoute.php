<?php

namespace App\Filament\Resources\CmsRouteResource\Pages;

use App\Filament\Resources\CmsRouteResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCmsRoute extends EditRecord
{
    protected static string $resource = CmsRouteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
