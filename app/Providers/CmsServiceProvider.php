<?php

namespace App\Providers;

use App\Cms\Contracts\Repositories\EntityRepositoryInterface;
use App\Cms\Contracts\Repositories\EntryRepositoryInterface;
use App\Cms\Contracts\Repositories\FieldRepositoryInterface;
use App\Cms\Repositories\EloquentEntityRepository;
use App\Cms\Repositories\EloquentEntryRepository;
use App\Cms\Repositories\EloquentFieldRepository;
use Illuminate\Support\ServiceProvider;

class CmsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(EntityRepositoryInterface::class, EloquentEntityRepository::class);
        $this->app->bind(FieldRepositoryInterface::class, EloquentFieldRepository::class);
        $this->app->bind(EntryRepositoryInterface::class, EloquentEntryRepository::class);
    }
}
