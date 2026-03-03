<?php

namespace App\Filament\Resources\CmsFieldResource\Pages;

use App\Cms\Services\SchemaCacheService;
use App\Filament\Resources\CmsFieldResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCmsField extends EditRecord
{
    protected static string $resource = CmsFieldResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        app(SchemaCacheService::class)->forgetEntity($this->record->entity->slug);
    }

    protected function afterDelete(): void
    {
        app(SchemaCacheService::class)->forgetEntity($this->record->entity->slug);
    }
}
