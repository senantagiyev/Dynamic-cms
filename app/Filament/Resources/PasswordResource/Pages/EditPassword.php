<?php

namespace App\Filament\Resources\PasswordResource\Pages;

use App\Filament\Resources\PasswordResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPassword extends EditRecord
{
    protected static string $resource = PasswordResource::class;
    protected function authorizeAccess(): void
    {
        if (!auth()->check() || !auth()->user()->hasRole('super_admin')) {
            abort(403, 'Bu səhifəyə yalnız super admin daxil ola bilər.');
        }
    }


    // protected function mutateFormDataBeforeSave(array $data): array
    // {
    //     if (!empty($data['two_factor_enabled']) && empty($this->record->google2fa_secret)) {
    //         $google2fa = new Google2FA();
    //         $data['google2fa_secret'] = $google2fa->generateSecretKey();
    //     }

    //     return $data;
    // }
    

    // protected function getHeaderActions(): array
    // {
    //     return [
    //         // Actions\Action::make('2fa_qr')
    //         //     ->label('2FA QR Kod')
    //         //     ->modalHeading('Google Authenticator üçün QR kod')
    //         //     ->modalContent(fn() => view('filament.qr-modal', [
    //         //         'qr' => $this->getQrCodeUrl($this->record),
    //         //     ]))
    //         //     ->visible(fn() => $this->record?->two_factor_enabled),
    //     ];
    // }

    // public function getQrCodeUrl(User $user): ?string
    // {
    //     if (!$user->google2fa_secret) {
    //         return null;
    //     }

    //     $google2fa = new Google2FA();
    //     $company = config('app.name');
    //     $email = $user->email;

    //     $qrData = $google2fa->getQRCodeUrl(
    //         $company,
    //         $email,
    //         $user->google2fa_secret
    //     );

    //     $writer = new Writer(
    //         new ImageRenderer(
    //             new RendererStyle(200),
    //             new SvgImageBackEnd()
    //         )
    //     );

    //     return 'data:image/svg+xml;base64,' . base64_encode($writer->writeString($qrData));
    // }
}
