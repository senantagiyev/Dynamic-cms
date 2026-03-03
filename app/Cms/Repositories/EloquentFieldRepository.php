<?php

namespace App\Cms\Repositories;

use App\Cms\Contracts\Repositories\FieldRepositoryInterface;
use App\Models\Cms\CmsField;
use Illuminate\Support\Collection;

class EloquentFieldRepository implements FieldRepositoryInterface
{
    public function getActiveForEntity(int $entityId): Collection
    {
        return CmsField::query()
            ->where('entity_id', $entityId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }
}
