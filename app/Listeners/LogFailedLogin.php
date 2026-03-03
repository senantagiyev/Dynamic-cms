<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\Request;
use App\Models\AuditLog;

class LogFailedLogin
{
    public function handle(Failed $event): void
    {
        AuditLog::create([
            'user_id'   => null,
            'email'     => $event->credentials['email'] ?? null,
            'ip'        => Request::ip(),
            'user_agent'=> Request::header('User-Agent'),
            'status'    => 'failed',
        ]);
    }
}
