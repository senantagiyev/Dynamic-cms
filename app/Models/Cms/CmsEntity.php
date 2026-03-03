<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CmsEntity extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'icon',
        'config',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'config' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function fields(): HasMany
    {
        return $this->hasMany(CmsField::class, 'entity_id')->orderBy('sort_order');
    }

    public function relations(): HasMany
    {
        return $this->hasMany(CmsRelation::class, 'entity_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(CmsEntry::class, 'entity_id');
    }
}
