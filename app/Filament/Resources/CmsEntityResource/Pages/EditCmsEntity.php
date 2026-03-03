<?php

namespace App\Filament\Resources\CmsEntityResource\Pages;

use App\Cms\Services\SchemaCacheService;
use App\Filament\Resources\CmsEntityResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCmsEntity extends EditRecord
{
    protected static string $resource = CmsEntityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        app(SchemaCacheService::class)->forgetEntity($this->record->slug);
    }

    protected function afterDelete(): void
    {
        app(SchemaCacheService::class)->forgetEntity($this->record->slug);
    }
}
