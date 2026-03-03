<?php

namespace App\Models\Backend;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{

    protected $fillable = [
        'title',
        'short_description',
        'description',
        'button_text',
        'image',
        'is_active',
        'link',
        'open_in_new_tab',
        'ordering'
    ];

    protected $casts = [
        'title' => 'array',
        'description' => 'array',
        'short_description' => 'array',
        'button_text' => 'array',
        'open_in_new_tab' => 'boolean',
    ];

    public function getTranslated($field)
    {
        $locale = app()->getLocale();
        return $this->{$field}[$locale] ?? $this->{$field}['az'] ?? '';
    }
}
