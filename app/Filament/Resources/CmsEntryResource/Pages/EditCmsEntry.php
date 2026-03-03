<?php

namespace App\Filament\Resources\CmsEntryResource\Pages;

use App\Cms\Services\EntryService;
use App\Cms\Services\ValidationCompilerService;
use App\Filament\Resources\CmsEntryResource;
use App\Models\Cms\CmsEntity;
use App\Models\Cms\CmsEntryRelation;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCmsEntry extends EditRecord
{
    protected static string $resource = CmsEntryResource::class;

    private array $relations = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $relations = CmsEntryRelation::query()
            ->with('relationField:id,slug')
            ->where('entry_id', $this->record->id)
            ->get()
            ->groupBy(fn(CmsEntryRelation $relation) => $relation->relationField?->slug)
            ->map(fn($items) => $items->pluck('target_entry_id')->values()->all())
            ->filter(fn($_, $slug) => filled($slug))
            ->all();

        $data['fields'] = $data['data'] ?? [];
        $data['relations'] = $relations;
        $data['entity_id'] = $data['entity_id'] ?? $this->record->entity_id;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $entityId = (int) ($data['entity_id'] ?? $this->record->entity_id);
        $entity = CmsEntity::query()->with('fields.relation')->findOrFail($entityId);

        validator($data, app(ValidationCompilerService::class)->compile($entity->fields, 'fields'))->validate();

        $normalized = app(EntryService::class)->normalizePayload($entity, $data);
        $this->relations = $normalized['relations'];

        $data['entity_id'] = $entityId;
        $data['data'] = $normalized['data'];
        $data['updated_by'] = auth()->id();

        unset($data['fields'], $data['relations']);

        return $data;
    }

    protected function afterSave(): void
    {
        app(EntryService::class)->syncRelations($this->record, $this->relations);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
