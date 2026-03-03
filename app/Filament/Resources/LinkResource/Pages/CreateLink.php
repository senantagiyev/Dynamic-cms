<?php

namespace App\Filament\Resources\LinkResource\Pages;

use App\Filament\Resources\LinkResource;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateLink extends CreateRecord
{
    protected static string $resource = LinkResource::class;

    protected function authorizeAccess(): void
    {
        if (Filament::auth()->user()->cannot('create_link')) {
            abort(403);
        }
    }
}
