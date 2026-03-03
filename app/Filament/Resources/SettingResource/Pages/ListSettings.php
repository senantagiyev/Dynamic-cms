<?php

namespace App\Filament\Resources\SettingResource\Pages;

use App\Filament\Resources\SettingResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSettings extends ListRecords
{
    protected static string $resource = SettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->visible(),
        ];
    }

    // protected function authorizeAccess(): void
    // {
    //     if (auth()->user()->cannot('view_setting')) {
    //         abort(403);
    //     }
    // }
}
