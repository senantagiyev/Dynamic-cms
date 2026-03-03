<?php

namespace App\Filament\Resources\HeaderMenuResource\Pages;

use App\Filament\Resources\HeaderMenuResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditHeaderMenu extends EditRecord
{
    protected static string $resource = HeaderMenuResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()->visible(fn() => auth()->user()->can('delete_header::menu')),
        ];
    }

    protected function authorizeAccess(): void
    {
        if (auth()->user()->cannot('update_header::menu')) {
            abort(403);
        }
    }
}
