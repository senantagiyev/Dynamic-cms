<?php

namespace App\Filament\Resources\FooterMenuResource\Pages;

use App\Filament\Resources\FooterMenuResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditFooterMenu extends EditRecord
{
    protected static string $resource = FooterMenuResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()->visible(fn() => auth()->user()->can('delete_footer::menu')),
        ];
    }

    protected function authorizeAccess(): void
    {
        if (auth()->user()->cannot('update_footer::menu')) {
            abort(403);
        }
    }
}
