<?php

namespace App\Filament\Resources\FooterMenuResource\Pages;

use App\Filament\Resources\FooterMenuResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListFooterMenus extends ListRecords
{
    protected static string $resource = FooterMenuResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->visible(fn() => auth()->user()->can('create_footer::menu')),
        ];
    }

    protected function authorizeAccess(): void
    {
        if (auth()->user()->cannot('view_footer::menu')) {
            abort(403);
        }
    }
}
