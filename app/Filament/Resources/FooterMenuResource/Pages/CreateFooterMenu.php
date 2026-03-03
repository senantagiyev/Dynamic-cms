<?php

namespace App\Filament\Resources\FooterMenuResource\Pages;

use App\Filament\Resources\FooterMenuResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFooterMenu extends CreateRecord
{
    protected static string $resource = FooterMenuResource::class;

    protected function authorizeAccess(): void
    {
        if (auth()->user()->cannot(abilities: 'create_footer::menu')) {
            abort(403);
        }
    }
}
