<?php

namespace App\Filament\Resources\StopWordResource\Pages;

use App\Filament\Resources\StopWordResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListStopWords extends ListRecords
{
    protected static string $resource = StopWordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->visible(fn() => auth()->user()->hasRole('super_admin')),
        ];
    }
    protected function authorizeAccess(): void
    {
        if (!auth()->check() || !auth()->user()->hasRole('super_admin')) {
            abort(403, 'Bu səhifəyə yalnız super admin daxil ola bilər.');
        }
    }
}
