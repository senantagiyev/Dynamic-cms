<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmsRoute extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'path',
        'view',
        'entity_id',
        'is_active',
        'config',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'config' => 'array',
        ];
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(CmsEntity::class, 'entity_id');
    }

    public function normalizedPath(): string
    {
        $path = trim((string) $this->path);
        $path = '/' . trim($path, '/');

        return $path === '/' ? '/' : rtrim($path, '/');
    }
}
