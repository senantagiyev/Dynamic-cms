<?php

namespace App\Cms\Services;

use App\Models\Cms\CmsEntry;
use App\Models\Cms\CmsField;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Tabs\Tab;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;

class DynamicFormSchemaService
{
    public function __construct(
        private readonly TranslationService $translations,
        private readonly EntryLabelService $entryLabelService,
    ) {
    }

    /** @param iterable<int, CmsField> $fields */
    public function build(iterable $fields): array
    {
        $schema = [];

        foreach ($fields as $field) {
            $schema[] = $this->buildField($field);
        }

        return $schema;
    }

    private function buildField(CmsField $field): mixed
    {
        if ($field->type === 'json') {
            return $this->buildJsonField($field);
        }

        if ($field->is_translatable) {
            return Tabs::make($field->name)
                ->tabs(
                    collect($this->translations->locales())
                        ->map(fn(string $locale) => Tab::make(strtoupper($locale))
                            ->schema([
                                $this->baseFieldComponent($field, "fields.{$field->slug}.{$locale}", $locale),
                            ]))
                        ->all()
                )
                ->columnSpanFull();
        }

        if ($field->type === 'relation') {
            return $this->buildRelationField($field);
        }

        return $this->baseFieldComponent($field, "fields.{$field->slug}");
    }

    private function buildJsonField(CmsField $field): mixed
    {
        $jsonFields = is_array($field->options) ? ($field->options['json_fields'] ?? []) : [];
        $isRepeatable = (bool) data_get($field->options, 'json_repeatable', true);

        if (!is_array($jsonFields) || $jsonFields === []) {
            return Textarea::make("fields.{$field->slug}")
                ->label($field->name)
                ->rows(6)
                ->required($field->is_required)
                ->columnSpanFull();
        }

        if ($isRepeatable) {
            return Repeater::make("fields.{$field->slug}")
                ->label($field->name)
                ->addActionLabel('Yeni element')
                ->defaultItems(0)
                ->reorderable()
                ->collapsible()
                ->schema($this->buildJsonSubFields($jsonFields, ''))
                ->required($field->is_required)
                ->columnSpanFull();
        }

        return Section::make($field->name)
            ->collapsible()
            ->columns(2)
            ->schema($this->buildJsonSubFields($jsonFields, "fields.{$field->slug}"))
            ->columnSpanFull();
    }

    /** @param array<int, array<string, mixed>> $jsonFields */
    private function buildJsonSubFields(array $jsonFields, string $basePath): array
    {
        $schema = [];

        foreach ($jsonFields as $subField) {
            $key = (string) ($subField['key'] ?? '');

            if ($key === '') {
                continue;
            }

            $label = (string) ($subField['label'] ?? str($key)->headline());
            $type = (string) ($subField['type'] ?? 'text');
            $isTranslatable = (bool) ($subField['is_translatable'] ?? false);

            $statePath = $basePath !== '' ? "{$basePath}.{$key}" : $key;

            if ($isTranslatable) {
                $schema[] = Tabs::make($label)
                    ->tabs(
                        collect($this->translations->locales())
                            ->map(fn(string $locale) => Tab::make(strtoupper($locale))
                                ->schema([
                                    $this->definitionComponent($subField, $label, $type, "{$statePath}.{$locale}", $locale),
                                ]))
                            ->all()
                    )
                    ->columnSpanFull();

                continue;
            }

            $schema[] = $this->definitionComponent($subField, $label, $type, $statePath);
        }

        return $schema;
    }

    private function definitionComponent(array $definition, string $label, string $type, string $statePath, ?string $locale = null): mixed
    {
        $required = (bool) ($definition['is_required'] ?? false);
        $placeholder = $this->resolveArrayMeta($definition['placeholder'] ?? null, $locale);
        $default = $this->resolveArrayMeta($definition['default_value'] ?? null, $locale);
        $choices = $this->resolveChoices(['choices' => $definition['choices'] ?? []]);
        $rules = is_array($definition['validation_rules'] ?? null) ? $definition['validation_rules'] : [];

        $component = match ($type) {
            'text', 'email', 'password', 'code_editor' => TextInput::make($statePath),
            'textarea' => Textarea::make($statePath),
            'number' => TextInput::make($statePath)->numeric(),
            'date' => DatePicker::make($statePath),
            'datetime' => DateTimePicker::make($statePath),
            'boolean' => Toggle::make($statePath),
            'select' => Select::make($statePath)->options($choices),
            'radio' => Radio::make($statePath)->options($choices),
            'checkbox' => Checkbox::make($statePath),
            'image' => FileUpload::make($statePath)->image(),
            'file' => FileUpload::make($statePath),
            'gallery' => FileUpload::make($statePath)->multiple()->image(),
            'repeater' => Repeater::make($statePath)->simple(TextInput::make('value')),
            'rich_editor' => RichEditor::make($statePath),
            'markdown' => MarkdownEditor::make($statePath),
            'key_value' => KeyValue::make($statePath),
            default => TextInput::make($statePath),
        };

        $component = $component
            ->label($label)
            ->required($required)
            ->rules($rules)
            ->default($default)
            ->columnSpanFull();

        if (in_array($type, ['rich_editor', 'markdown'], true) && method_exists($component, 'formatStateUsing')) {
            $component = $component
                ->formatStateUsing(fn($state) => is_string($state) ? ($state === 'undefined' ? '' : $state) : '')
                ->dehydrateStateUsing(fn($state) => is_string($state) ? trim($state) : '');
        }

        if (is_string($placeholder) && method_exists($component, 'placeholder')) {
            $component = $component->placeholder($placeholder);
        }

        return $component;
    }

    private function buildRelationField(CmsField $field): Select
    {
        $relation = $field->relation()->first();
        $relationType = $relation?->relation_type;
        $isMultiple = in_array($relationType, ['hasMany', 'manyToMany', 'morphMany'], true);

        return Select::make("relations.{$field->slug}")
            ->label($field->name)
            ->multiple($isMultiple)
            ->searchable()
            ->preload()
            ->required($field->is_required)
            ->options(fn() => $this->getRelationOptions($relation?->target_entity_id, $relation?->display_field_slug))
            ->getOptionLabelUsing(function ($value) use ($relation): ?string {
                if (!$relation || !$value) {
                    return null;
                }

                $entry = CmsEntry::query()->where('entity_id', $relation->target_entity_id)->find($value);

                return $entry ? $this->entryLabelService->make($entry, $relation->display_field_slug) : null;
            })
            ->getOptionLabelsUsing(function (array $values) use ($relation): array {
                if (!$relation || $values === []) {
                    return [];
                }

                return CmsEntry::query()
                    ->where('entity_id', $relation->target_entity_id)
                    ->whereIn('id', $values)
                    ->get()
                    ->mapWithKeys(fn(CmsEntry $entry) => [
                        $entry->id => $this->entryLabelService->make($entry, $relation->display_field_slug),
                    ])
                    ->all();
            });
    }

    private function getRelationOptions(?int $targetEntityId, ?string $displayField): array
    {
        if (!$targetEntityId) {
            return [];
        }

        return CmsEntry::query()
            ->where('entity_id', $targetEntityId)
            ->latest('id')
            ->limit(1000)
            ->get()
            ->mapWithKeys(fn(CmsEntry $entry) => [
                $entry->id => $this->entryLabelService->make($entry, $displayField),
            ])
            ->all();
    }

    private function baseFieldComponent(CmsField $field, string $statePath, ?string $locale = null): mixed
    {
        $label = $field->name;
        $required = $field->is_required;
        $placeholder = $this->resolvePlaceholder($field, $locale);
        $default = $this->resolveDefaultValue($field, $locale);
        $choices = $this->resolveChoices($field->options);

        $component = match ($field->type) {
            'text', 'email', 'password', 'code_editor' => TextInput::make($statePath),
            'textarea' => Textarea::make($statePath),
            'number' => TextInput::make($statePath)->numeric(),
            'date' => DatePicker::make($statePath),
            'datetime' => DateTimePicker::make($statePath),
            'boolean' => Toggle::make($statePath),
            'select' => Select::make($statePath)->options($choices),
            'radio' => Radio::make($statePath)->options($choices),
            'checkbox' => Checkbox::make($statePath),
            'image' => FileUpload::make($statePath)->image(),
            'file' => FileUpload::make($statePath),
            'gallery' => FileUpload::make($statePath)->multiple()->image(),
            'repeater' => Repeater::make($statePath)->simple(TextInput::make('value')),
            'rich_editor' => RichEditor::make($statePath),
            'markdown' => MarkdownEditor::make($statePath),
            'key_value' => KeyValue::make($statePath),
            default => TextInput::make($statePath),
        };

        $rules = is_array($field->validation_rules) ? $field->validation_rules : [];

        $component = $component
            ->label($label)
            ->required($required)
            ->rules($rules)
            ->default($default)
            ->columnSpanFull();

        if (in_array($field->type, ['rich_editor', 'markdown'], true) && method_exists($component, 'formatStateUsing')) {
            $component = $component
                ->formatStateUsing(fn($state) => is_string($state) ? ($state === 'undefined' ? '' : $state) : '')
                ->dehydrateStateUsing(fn($state) => is_string($state) ? trim($state) : '');
        }

        if (is_string($placeholder) && method_exists($component, 'placeholder')) {
            $component = $component->placeholder($placeholder);
        }

        return $component;
    }

    private function resolvePlaceholder(CmsField $field, ?string $locale = null): ?string
    {
        return is_scalar($this->resolveArrayMeta($field->placeholder, $locale))
            ? (string) $this->resolveArrayMeta($field->placeholder, $locale)
            : null;
    }

    private function resolveDefaultValue(CmsField $field, ?string $locale = null): mixed
    {
        return $this->resolveArrayMeta($field->default_value, $locale);
    }

    private function resolveArrayMeta(mixed $meta, ?string $locale = null): mixed
    {
        if (!is_array($meta)) {
            return null;
        }

        $activeLocale = $locale ?? app()->getLocale();
        $fallbackLocale = $this->translations->defaultLocale();

        return $meta[$activeLocale]
            ?? $meta[$fallbackLocale]
            ?? $meta['value']
            ?? $this->firstScalar($meta);
    }

    private function resolveChoices(mixed $options): array
    {
        $choices = is_array($options) ? ($options['choices'] ?? []) : [];

        if (!is_array($choices)) {
            return [];
        }

        return collect($choices)
            ->mapWithKeys(function ($value, $key): array {
                if (is_numeric($key)) {
                    return [(string) $value => (string) $value];
                }

                return [(string) $key => (string) $value];
            })
            ->all();
    }

    private function firstScalar(array $items): mixed
    {
        foreach ($items as $value) {
            if (is_scalar($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }
}
