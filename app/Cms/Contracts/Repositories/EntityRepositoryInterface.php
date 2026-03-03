<?php

namespace App\Cms\Contracts\Repositories;

use App\Models\Cms\CmsEntity;
use Illuminate\Support\Collection;

interface EntityRepositoryInterface
{
    public function findBySlug(string $slug): ?CmsEntity;

    public function allActive(): Collection;
}
