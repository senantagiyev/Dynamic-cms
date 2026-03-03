<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    public function showForm()
    {
        return view('auth.2fa'); 
    }

    public function verify(Request $request)
    {
        $request->validate([
            'code' => 'required|digits:6',
        ]);

        $userId = session('2fa:user:id');
        $user = User::find($userId);

        if (! $user) {
            return redirect()->route('filament.admin.auth.login');
        }

        $google2fa = new Google2FA();

        if ($google2fa->verifyKey($user->google2fa_secret, $request->code)) {
            auth()->login($user);
            session()->forget('2fa:user:id');

            return redirect()->intended('/admin'); 
        }

        return back()->withErrors(['code' => 'Daxil etdiyiniz kod yanlışdır.']);
    }
}
