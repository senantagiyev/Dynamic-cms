<?php

namespace App\Filament\Resources\CmsEntityResource\Pages;

use App\Filament\Resources\CmsEntityResource;
use App\Cms\Services\SchemaCacheService;
use Filament\Resources\Pages\CreateRecord;

class CreateCmsEntity extends CreateRecord
{
    protected static string $resource = CmsEntityResource::class;

    protected function afterCreate(): void
    {
        app(SchemaCacheService::class)->forgetEntity($this->record->slug);
    }
}
