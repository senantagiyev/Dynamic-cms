<?php

namespace App\Filament\Resources\SettingResource\Pages;

use App\Filament\Resources\SettingResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSetting extends EditRecord
{
    protected static string $resource = SettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()->visible(),
        ];
    }

    // protected function authorizeAccess(): void
    // {
    //     if (auth()->user()->cannot('update_setting')) {
    //         abort(403);
    //     }
    // }
}
