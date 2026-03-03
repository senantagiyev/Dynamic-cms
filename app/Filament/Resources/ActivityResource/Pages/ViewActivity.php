<?php

namespace App\Filament\Resources\ActivityResource\Pages;

use Filament\Resources\Pages\ViewRecord;

class ViewActivity extends ViewRecord
{
    public static function getResource(): string
    {
        return config('filament-logger.activity_resource');
    }

    protected function authorizeAccess(): void
    {
        if (!auth()->user()->hasRole('super_admin')) {
            abort(403);
        }
    }
}
