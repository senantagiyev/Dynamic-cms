<?php

namespace App\Filament\Resources\CmsEntryResource\Pages;

use App\Cms\Services\EntryService;
use App\Cms\Services\ValidationCompilerService;
use App\Filament\Resources\CmsEntryResource;
use App\Models\Cms\CmsEntity;
use Filament\Resources\Pages\CreateRecord;

class CreateCmsEntry extends CreateRecord
{
    protected static string $resource = CmsEntryResource::class;

    private array $relations = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $entityId = (int) ($data['entity_id'] ?? 0);
        $entity = CmsEntity::query()->with('fields.relation')->findOrFail($entityId);

        validator($data, app(ValidationCompilerService::class)->compile($entity->fields, 'fields'))->validate();

        $normalized = app(EntryService::class)->normalizePayload($entity, $data);
        $this->relations = $normalized['relations'];

        $data['entity_id'] = $entityId;
        $data['data'] = $normalized['data'];
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        unset($data['fields'], $data['relations']);

        return $data;
    }

    protected function afterCreate(): void
    {
        app(EntryService::class)->syncRelations($this->record, $this->relations);
    }
}
