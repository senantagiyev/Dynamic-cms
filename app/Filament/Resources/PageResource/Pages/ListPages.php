<?php

namespace App\Filament\Resources\PageResource\Pages;

use App\Filament\Resources\PageResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPages extends ListRecords
{
    protected static string $resource = PageResource::class;
    public static function getResource(): string
    {
        return config('filament-fabricator.page-resource') ?? static::$resource;
    }
    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->visible(fn() => auth()->user()->can('create_page')),
        ];
    }

    protected function authorizeAccess(): void
    {
        if (auth()->user()->cannot('view_page')) {
            abort(403);
        }
    }
}
