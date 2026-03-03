<?php

namespace App\Http\Responses;

use Filament\Http\Responses\Auth\Contracts\LoginResponse as LoginResponseContract;
use Filament\Facades\Filament;

class TwoFactorLoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        $user = auth()->user();

        if ($user->two_factor_enabled) {
            session(['2fa:user:id' => $user->id]);
            auth()->logout();

            return redirect()->route('2fa.form');
        }

        return redirect()->intended('/admin');
    }
}
