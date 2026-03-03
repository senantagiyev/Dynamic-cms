<?php

namespace App\Filament\Resources\PageResource\Pages;

use App\Filament\Resources\PageResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()->visible(fn () => auth()->user()->can('delete_page')),
        ];
    }

    protected function authorizeAccess(): void
    {
        if (auth()->user()->cannot('update_page')) {
            abort(403);
        }
    }
}
