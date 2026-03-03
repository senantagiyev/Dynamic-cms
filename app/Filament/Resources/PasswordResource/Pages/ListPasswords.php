<?php

namespace App\Filament\Resources\PasswordResource\Pages;

use App\Filament\Resources\PasswordResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPasswords extends ListRecords
{
    protected static string $resource = PasswordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->visible(fn() => auth()->user()->can('create_user')),
        ];
    }
    protected function authorizeAccess(): void
    {
        if (!auth()->check() || !auth()->user()->hasRole('super_admin')) {
            abort(403, 'Bu səhifəyə yalnız super admin daxil ola bilər.');
        }
    }
}
