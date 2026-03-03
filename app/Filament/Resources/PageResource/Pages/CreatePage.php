<?php

namespace App\Filament\Resources\PageResource\Pages;

use App\Filament\Resources\PageResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    protected function authorizeAccess(): void
    {
        if (auth()->user()->cannot(abilities: 'create_page')) {
            abort(403);
        }
    }
}
