<?php

namespace App\Filament\Resources\ProductResource\Pages;

use Filament\Actions;
use App\Models\Attribute;
use App\Models\ProductAttribute;
use Filament\Resources\Pages\EditRecord;
use App\Filament\Resources\ProductResource;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $product = $this->record;
        $attributes = $this->data['attributes'] ?? [];

        foreach ($attributes as $attributeId => $value) {

            if ($value === null || $value === '')
                continue;

            $attribute = Attribute::find($attributeId);

            ProductAttribute::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'attribute_id' => $attributeId,
                ],
                [
                    'value_number' => $attribute->type === 'range' ? $value : null,
                    'value_text' => $attribute->type === 'checkbox'
                        ? ['az' => $value]
                        : null,
                    'value_boolean' => $attribute->type === 'boolean' ? $value : null,
                ]
            );
        }
    }
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $attributes = ProductAttribute::where('product_id', $this->record->id)->get();

        foreach ($attributes as $attr) {
            $data['attributes'][$attr->attribute_id] =
                $attr->value_number
                ?? ($attr->value_text['az'] ?? null)
                ?? $attr->value_boolean;
        }

        return $data;
    }

}
