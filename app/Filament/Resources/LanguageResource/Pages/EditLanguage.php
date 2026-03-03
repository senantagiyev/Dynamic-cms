<?php

namespace App\Filament\Resources\LanguageResource\Pages;

use App\Filament\Resources\LanguageResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditLanguage extends EditRecord
{
    protected static string $resource = LanguageResource::class;
    protected function authorizeAccess(): void
    {
        abort_unless(auth()->user()?->hasRole('super_admin'), 403);
    }

}
