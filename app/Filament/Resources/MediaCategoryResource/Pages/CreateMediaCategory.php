<?php

namespace App\Filament\Resources\MediaCategoryResource\Pages;

use App\Filament\Resources\MediaCategoryResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateMediaCategory extends CreateRecord
{
    protected static string $resource = MediaCategoryResource::class;

    protected function authorizeAccess(): void
    {
        if (auth()->user()->cannot('create_media::category')) {
            abort(403);
        }
    }
}
