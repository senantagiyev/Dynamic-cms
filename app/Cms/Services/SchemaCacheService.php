<?php

namespace App\Cms\Services;

use App\Cms\Contracts\Repositories\EntityRepositoryInterface;
use App\Models\Cms\CmsEntity;
use Illuminate\Support\Facades\Cache;

class SchemaCacheService
{
    public function __construct(private readonly EntityRepositoryInterface $entities)
    {
    }

    public function getEntityBySlug(string $slug): ?CmsEntity
    {
        $key = sprintf('%s:%s', config('cms.cache.prefix'), $slug);

        return Cache::remember(
            $key,
            now()->addSeconds((int) config('cms.cache.schema_ttl', 3600)),
            fn() => $this->entities->findBySlug($slug)
        );
    }

    public function forgetEntity(string $slug): void
    {
        Cache::forget(sprintf('%s:%s', config('cms.cache.prefix'), $slug));
    }
}
