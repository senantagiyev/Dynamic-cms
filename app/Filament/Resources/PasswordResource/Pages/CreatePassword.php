<?php

namespace App\Filament\Resources\PasswordResource\Pages;

use App\Filament\Resources\PasswordResource;
use PragmaRX\Google2FA\Google2FA;
use Filament\Resources\Pages\CreateRecord;

class CreatePassword extends CreateRecord
{
    protected static string $resource = PasswordResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (!empty($data['two_factor_enabled']) && empty($data['google2fa_secret'])) {
            $google2fa = new Google2FA();
            $data['google2fa_secret'] = $google2fa->generateSecretKey();
        }

        return $data;
    }
}
