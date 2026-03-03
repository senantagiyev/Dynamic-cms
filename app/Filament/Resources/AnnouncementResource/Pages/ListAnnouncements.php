<?php

namespace App\Filament\Resources\AnnouncementResource\Pages;

use App\Filament\Resources\AnnouncementResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAnnouncements extends ListRecords
{
    protected static string $resource = AnnouncementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->visible(fn() => auth()->user()->can('create_announcement')),  // `create_announcement` icazəsi ilə Create Action göstərilir
        ];
    }

    protected function authorizeAccess(): void
    {
        if (auth()->user()->cannot('view_announcement')) {
            abort(403);
        }
    }
}

