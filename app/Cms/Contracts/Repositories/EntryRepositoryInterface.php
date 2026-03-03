<?php

namespace App\Cms\Contracts\Repositories;

use App\Models\Cms\CmsEntry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface EntryRepositoryInterface
{
    public function paginateByEntity(int $entityId, int $perPage = 20): LengthAwarePaginator;

    public function findForEntity(int $entityId, int $entryId): ?CmsEntry;
}
