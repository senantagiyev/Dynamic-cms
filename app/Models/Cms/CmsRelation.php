<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmsRelation extends Model
{
    use HasFactory;

    protected $fillable = [
        'entity_id',
        'field_id',
        'relation_type',
        'target_entity_id',
        'display_field_slug',
        'config',
    ];

    protected function casts(): array
    {
        return [
            'config' => 'array',
        ];
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(CmsEntity::class, 'entity_id');
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(CmsField::class, 'field_id');
    }

    public function targetEntity(): BelongsTo
    {
        return $this->belongsTo(CmsEntity::class, 'target_entity_id');
    }
}
