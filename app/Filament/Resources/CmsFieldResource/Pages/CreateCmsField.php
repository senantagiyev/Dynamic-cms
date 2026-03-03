<?php

namespace App\Filament\Resources\CmsFieldResource\Pages;

use App\Cms\Services\SchemaCacheService;
use App\Filament\Resources\CmsFieldResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCmsField extends CreateRecord
{
    protected static string $resource = CmsFieldResource::class;

    protected function afterCreate(): void
    {
        app(SchemaCacheService::class)->forgetEntity($this->record->entity->slug);
    }
}
