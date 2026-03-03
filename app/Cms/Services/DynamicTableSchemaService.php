<?php

namespace App\Cms\Services;

use App\Models\Cms\CmsField;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;

class DynamicTableSchemaService
{
    /** @param iterable<int, CmsField> $fields */
    public function build(iterable $fields): array
    {
        $columns = [
            TextColumn::make('id')->label('ID')->sortable(),
        ];

        $locale = request()->query('locale', app()->getLocale());

        foreach ($fields as $field) {
            if ($field->type === 'relation') {
                continue;
            }

            $path = $field->is_translatable
                ? "data.{$field->slug}.{$locale}"
                : "data.{$field->slug}";

            if ($field->type === 'boolean') {
                $columns[] = IconColumn::make($path)
                    ->label($field->name)
                    ->boolean();

                continue;
            }

            $columns[] = TextColumn::make($path)
                ->label($field->name)
                ->searchable(in_array($field->type, ['text', 'textarea', 'email'], true))
                ->sortable();
        }

        $columns[] = TextColumn::make('status')->badge()->sortable();
        $columns[] = TextColumn::make('updated_at')->dateTime()->sortable();

        return $columns;
    }
}
