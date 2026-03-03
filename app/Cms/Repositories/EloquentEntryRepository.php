<?php

namespace App\Cms\Repositories;

use App\Cms\Contracts\Repositories\EntryRepositoryInterface;
use App\Models\Cms\CmsEntry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentEntryRepository implements EntryRepositoryInterface
{
    public function paginateByEntity(int $entityId, int $perPage = 20): LengthAwarePaginator
    {
        return CmsEntry::query()
            ->where('entity_id', $entityId)
            ->latest('id')
            ->paginate($perPage);
    }

    public function findForEntity(int $entityId, int $entryId): ?CmsEntry
    {
        return CmsEntry::query()
            ->where('entity_id', $entityId)
            ->find($entryId);
    }
}
