<?php

namespace App\Filament\Resources\RoleResource\Pages;

use App\Filament\Resources\RoleResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewRole extends ViewRecord
{
    protected static string $resource = RoleResource::class;

    protected function getActions(): array
    {
        return [
            Actions\EditAction::make()->visible(fn() => auth()->user()->hasRole('super_admin')),
        ];
    }

    protected function authorizeAccess(): void
    {
        if (auth()->user()->hasRole('super_admin')) {
            abort(403);
        }
    }
}
