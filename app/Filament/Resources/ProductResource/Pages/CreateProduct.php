<?php

namespace App\Filament\Resources\ProductResource\Pages;

use Filament\Actions;
use App\Models\Attribute;
use App\Models\ProductAttribute;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\Resources\ProductResource;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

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

}
