<?php

namespace App\Cms\Repositories;

use App\Cms\Contracts\Repositories\EntityRepositoryInterface;
use App\Models\Cms\CmsEntity;
use Illuminate\Support\Collection;

class EloquentEntityRepository implements EntityRepositoryInterface
{
    public function findBySlug(string $slug): ?CmsEntity
    {
        return CmsEntity::query()
            ->with(['fields', 'relations'])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();
    }

    public function allActive(): Collection
    {
        return CmsEntity::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }
}
