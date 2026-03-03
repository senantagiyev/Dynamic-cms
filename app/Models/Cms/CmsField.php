<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmsField extends Model
{
    use HasFactory;

    protected $fillable = [
        'entity_id',
        'name',
        'slug',
        'type',
        'is_required',
        'is_translatable',
        'default_value',
        'placeholder',
        'validation_rules',
        'options',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'is_translatable' => 'boolean',
            'default_value' => 'array',
            'placeholder' => 'array',
            'validation_rules' => 'array',
            'options' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (CmsField $field): void {
            $relationPayload = is_array($field->options) ? ($field->options['relation'] ?? null) : null;

            if ($field->type !== 'relation' || !is_array($relationPayload)) {
                CmsRelation::query()->where('field_id', $field->id)->delete();

                return;
            }

            CmsRelation::query()->updateOrCreate(
                ['field_id' => $field->id],
                [
                    'entity_id' => $field->entity_id,
                    'relation_type' => $relationPayload['relation_type'] ?? 'belongsTo',
                    'target_entity_id' => (int) ($relationPayload['target_entity_id'] ?? 0),
                    'display_field_slug' => $relationPayload['display_field_slug'] ?? 'id',
                    'config' => $relationPayload['config'] ?? [],
                ]
            );
        });

        static::deleted(function (CmsField $field): void {
            CmsRelation::query()->where('field_id', $field->id)->delete();
        });
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(CmsEntity::class, 'entity_id');
    }

    public function relation(): BelongsTo
    {
        return $this->belongsTo(CmsRelation::class, 'id', 'field_id');
    }
}
