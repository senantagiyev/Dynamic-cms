<?php

namespace App\Filament\Resources\StopWordResource\Pages;

use App\Filament\Resources\StopWordResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditStopWord extends EditRecord
{
    protected static string $resource = StopWordResource::class;
    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->visible(
                    fn($record) =>
                    auth()->user()->hasRole('super_admin')
                    && auth()->id() !== $record->id
                ),
        ];
    }

    protected function authorizeAccess(): void
    {
        if (!auth()->check() || !auth()->user()->hasRole('super_admin')) {
            abort(403, 'Bu səhifəyə yalnız super admin daxil ola bilər.');
        }
    }
}
