<?php

namespace App\Filament\Resources\UserResource\Pages;

use Filament\Actions;
use PragmaRX\Google2FA\Google2FA;
use App\Filament\Resources\UserResource;
use Filament\Resources\Pages\EditRecord;
use App\Models\User;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->visible(
                    fn($record) =>
                    auth()->user()->hasRole('super_admin')
                    && auth()->id() !== $record->id
                ),

            Actions\Action::make('2fa_qr')
                ->label('2FA QR Kod')
                ->modalHeading('Google Authenticator üçün QR kod')
                ->modalContent(fn() => view('filament.qr-modal', [
                    'qr' => $this->getQrCodeUrl($this->record),
                ]))
                ->visible(fn() => $this->record?->two_factor_enabled),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (!empty($data['two_factor_enabled']) && empty($this->record->google2fa_secret)) {
            $google2fa = new Google2FA();
            $data['google2fa_secret'] = $google2fa->generateSecretKey();
        }

        return $data;
    }

    protected function authorizeAccess(): void
    {
        if (!auth()->check() || !auth()->user()->hasRole('super_admin')) {
            abort(403, 'Bu səhifəyə yalnız super admin daxil ola bilər.');
        }
    }


    public function getQrCodeUrl(User $user): ?string
    {
        if (!$user->google2fa_secret) {
            return null;
        }

        $google2fa = new Google2FA();
        $company = config('app.name');
        $email = $user->email;

        $qrData = $google2fa->getQRCodeUrl(
            $company,
            $email,
            $user->google2fa_secret
        );

        $writer = new Writer(
            new ImageRenderer(
                new RendererStyle(200),
                new SvgImageBackEnd()
            )
        );

        return 'data:image/svg+xml;base64,' . base64_encode($writer->writeString($qrData));
    }


}
