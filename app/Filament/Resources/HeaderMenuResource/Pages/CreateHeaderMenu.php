<?php

namespace App\Filament\Resources\HeaderMenuResource\Pages;

use App\Filament\Resources\HeaderMenuResource;
use Filament\Resources\Pages\CreateRecord;

class CreateHeaderMenu extends CreateRecord
{
    protected static string $resource = HeaderMenuResource::class;

    protected function authorizeAccess(): void
    {
        if (auth()->user()->cannot(abilities: 'create_header::menu')) {
            abort(403);
        }
    }
}
