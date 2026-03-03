<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value1',
        'value2',
        'user_id',
        'status',
    ];


    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeNotTrash($q)
    {
        return $q->whereNull('deleted_at');
    }

    public function scopeActive($q)
    {
        return $q->where('status', true);
    }
}
