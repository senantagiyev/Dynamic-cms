<?php

namespace App\Cms\Contracts\Repositories;

use App\Models\Cms\CmsField;
use Illuminate\Support\Collection;

interface FieldRepositoryInterface
{
    /** @return Collection<int, CmsField> */
    public function getActiveForEntity(int $entityId): Collection;
}
