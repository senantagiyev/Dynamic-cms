<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = [
        'email',
        'user_id',
        'status',
        'ip',
        'user_agent',
    ];
}
