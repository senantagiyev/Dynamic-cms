<?php

namespace App\Filament\Pages\Auth;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Auth\Login as BaseLogin;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Illuminate\Support\Facades\Http;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use DanHarrin\LivewireRateLimiting\WithRateLimiting;

class Login extends BaseLogin
{
    use WithRateLimiting;
    //    public ?string $recaptcha_token = null; // ✅ əlavə et

    protected static string $view = 'filament.pages.auth.login';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('email')->label('Email')->email()->required()->autocomplete()->autofocus()
                    ->extraInputAttributes(['tabindex' => 1]),

                TextInput::make('password')->label('Şifrə')->revealable()->password()->required()->extraInputAttributes(['tabindex' => 2]),

                Checkbox::make('remember')->label('Məni xatırla')->extraInputAttributes(['tabindex' => 3]),


                Hidden::make('recaptcha_token')->extraAttributes([
                    'id' => 'recaptcha_token'
                ]),

            ]);
    }



    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            Notification::make()
                ->title('Xəta')
                ->body('Çox sayda uğursuz cəhd. ' . $exception->secondsUntilAvailable . ' saniyə gözləyin.')
                ->danger()
                ->send();

            return null;
        }

        // reCAPTCHA yoxlaması burada YOXLANMALIDIR
        if (!$this->validateRecaptcha()) {
            return null; // Uğursuzdursa, proses buradaca dayansın
        }

        $data = $this->form->getState();

        if (
            !auth()->attempt([
                'email' => $data['email'],
                'password' => $data['password'],
            ], $data['remember'] ?? false)
        ) {
            // səhifəni reload et
            $this->dispatch('reloadPage');
            return null;
        }


        session()->regenerate();

        Notification::make()
            ->title('Uğurlu giriş')
            ->body('Sistəmə daxil oldunuz.')
            ->success()
            ->send();

        return app(LoginResponse::class);
    }


    protected function validateRecaptcha(): bool
    {
        $data = $this->form->getState();
        $recaptchaToken = $data['recaptcha_token'] ?? null;

        if (!$recaptchaToken) {
            Notification::make()
                ->title('Xəta')
                ->body('reCAPTCHA düzgün işləmir.')
                ->danger()
                ->send();

            return false;
        }

        $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
            'secret' => config('services.recaptcha.secret_key'),
            'response' => $recaptchaToken,
            'remoteip' => request()->ip(),
        ]);

        $result = $response->json();

        if (
            !isset($result['success']) ||
            !$result['success'] ||
            (isset($result['score']) && $result['score'] < 0.1)
        ) {
            Notification::make()
                ->title('Xəta')
                ->body('reCAPTCHA yoxlaması uğursuz oldu. Yenidən cəhd edin.')
                ->danger()
                ->send();

            return false;
        }

        return true;
    }


    public function getTitle(): string
    {
        return 'Daxil ol';
    }

    public function getHeading(): string
    {
        return 'SaffMan';
    }
}
