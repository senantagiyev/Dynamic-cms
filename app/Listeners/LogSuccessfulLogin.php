<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Request;
use App\Models\AuditLog;

class LogSuccessfulLogin
{
    public function handle(Login $event): void
    {
        AuditLog::create([
            'user_id'   => $event->user->id ?? null,
            'email'     => $event->user->email ?? null,
            'ip'        => Request::ip(),
            'user_agent'=> Request::header('User-Agent'),
            'status'    => 'success',
        ]);
    }
}
