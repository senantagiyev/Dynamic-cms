<?php

namespace App\Filament\Resources\HeaderMenuResource\Pages;

use App\Filament\Resources\HeaderMenuResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListHeaderMenus extends ListRecords
{
    protected static string $resource = HeaderMenuResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->visible(fn() => auth()->user()->can('create_header::menu')),
        ];
    }

    protected function authorizeAccess(): void
    {
        if (auth()->user()->cannot('view_header::menu')) {
            abort(403);
        }
    }
}
