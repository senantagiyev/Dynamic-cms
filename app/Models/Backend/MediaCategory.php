<?php

namespace App\Models\Backend;

use Illuminate\Database\Eloquent\Model;

class MediaCategory extends Model
{
    protected $table = 'media_categories';

    protected $fillable = [
        'name',
        'short_text',
        'image',
        'ordering',
        'is_active',
    ];
    
    protected $casts = [
        'name' => 'array',
        'short_text' => 'array',
        'is_active' => 'boolean',
    ];
}
