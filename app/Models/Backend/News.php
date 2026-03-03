<?php

namespace App\Models\Backend;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class News extends Model
{
    protected $table = 'news';

    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'short_text',
        'content',
        'main_image',
        'slider_images',
        'video_url',
        'category_id',
        'published_at',
        'ordering',
        'is_active',
        'view',
        'meta',
        'activate_at'
    ];

    protected $casts = [
        'title' => 'array',
        'short_text' => 'array',
        'content' => 'array',
        'slider_images' => 'array',
        'meta' => 'array',
        'published_at' => 'date',
        'activate_at' => 'date',
        'is_active' => 'boolean',
    ];
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    
    public function category()
    {
        return $this->belongsTo(MediaCategory::class, 'category_id');
    }
}
