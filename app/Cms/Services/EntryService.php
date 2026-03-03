<?php

namespace App\Cms\Services;

use App\Models\Cms\CmsEntry;
use App\Models\Cms\CmsEntryRelation;
use App\Models\Cms\CmsEntity;
use App\Models\Cms\CmsField;
use Illuminate\Support\Facades\Hash;

class EntryService
{
    public function __construct(private readonly TranslationService $translations)
    {
    }

    public function normalizePayload(CmsEntity $entity, array $payload): array
    {
        $data = [];
        $relations = data_get($payload, 'relations', []);

        foreach ($entity->fields as $field) {
            if ($field->type === 'relation') {
                continue;
            }

            $value = data_get($payload, "fields.{$field->slug}", data_get($payload, "data.{$field->slug}"));

            if ($field->type === 'json') {
                $data[$field->slug] = $this->normalizeJsonValue($field, $value);
                continue;
            }

            $data[$field->slug] = $this->normalizeSingleValue($field, $value);
        }

        return [
            'data' => $data,
            'relations' => is_array($relations) ? $relations : [],
        ];
    }

    public function syncRelations(CmsEntry $entry, array $relations): void
    {
        $entry->loadMissing('entity.fields.relation');

        CmsEntryRelation::query()->where('entry_id', $entry->id)->delete();

        foreach ($entry->entity->fields as $field) {
            if ($field->type !== 'relation') {
                continue;
            }

            $selected = $relations[$field->slug] ?? [];
            $selected = is_array($selected) ? $selected : [$selected];
            $selected = array_values(array_filter($selected));

            foreach ($selected as $position => $targetEntryId) {
                CmsEntryRelation::query()->create([
                    'entry_id' => $entry->id,
                    'relation_field_id' => $field->id,
                    'target_entry_id' => (int) $targetEntryId,
                    'position' => $position,
                    'morph_type' => null,
                ]);
            }
        }
    }

    private function normalizeJsonValue(CmsField $field, mixed $value): array
    {
        $jsonFields = is_array($field->options) ? ($field->options['json_fields'] ?? []) : [];
        $isRepeatable = (bool) data_get($field->options, 'json_repeatable', true);
        $input = is_array($value) ? $value : [];

        if (!is_array($jsonFields) || $jsonFields === []) {
            return $input;
        }

        if ($isRepeatable) {
            $normalizedItems = [];

            foreach ($input as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $normalizedItems[] = $this->normalizeJsonObject($jsonFields, $item);
            }

            return $normalizedItems;
        }

        return $this->normalizeJsonObject($jsonFields, $input);
    }

    /** @param array<int, array<string, mixed>> $jsonFields */
    private function normalizeJsonObject(array $jsonFields, array $input): array
    {
        $normalized = [];

        foreach ($jsonFields as $subField) {
            $key = (string) ($subField['key'] ?? '');

            if ($key === '') {
                continue;
            }

            $subValue = $input[$key] ?? null;
            $normalized[$key] = $this->normalizeSubFieldValue($subField, $subValue);
        }

        return $normalized;
    }

    private function normalizeSubFieldValue(array $definition, mixed $value): mixed
    {
        $type = (string) ($definition['type'] ?? 'text');
        $isTranslatable = (bool) ($definition['is_translatable'] ?? false);

        if ($isTranslatable) {
            return $this->translations->normalizeTranslatable(is_array($value) ? $value : []);
        }

        if ($type === 'password' && filled($value)) {
            return Hash::make((string) $value);
        }

        if ($type === 'rich_editor' && is_string($value)) {
            return $this->sanitizeRichText($value);
        }

        return $value;
    }

    private function normalizeSingleValue(CmsField $field, mixed $value): mixed
    {
        if ($field->is_translatable) {
            $value = $this->translations->normalizeTranslatable($value ?? []);
        }

        if ($field->type === 'password' && filled($value)) {
            $value = Hash::make((string) $value);
        }

        if ($field->type === 'rich_editor' && is_string($value)) {
            $value = $this->sanitizeRichText($value);
        }

        return $value;
    }

    private function sanitizeRichText(string $value): string
    {
        $value = trim($value);

        if ($value === 'undefined') {
            return '';
        }

        return strip_tags($value, '<p><a><strong><em><ul><ol><li><br><h1><h2><h3><blockquote><code>');
    }
}
