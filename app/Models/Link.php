<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Link extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'user_id',
        'title',
        'link_title',
        'link',
        'open_in_new_tab',
        'status',
        'ordering',
    ];

    protected $casts = [
        'title' => 'array',
        'status' => 'boolean',
        'open_in_new_tab' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->withDefault();
    }

    public function scopeNotTrash($q)
    {
        return $q->whereNull('deleted_at');
    }

    public function scopeActive($q)
    {
        return $q->where('status', true);
    }

    public function getTranslatedAttribute($attribute, $locale = null)
    {
        $locale = $locale ?? app()->getLocale();
        $value = $this->$attribute ?? [];
        if (isset($value[$locale])) {
            $data = $value[$locale];
            if (is_array($data) && empty(array_filter($data, fn($item) => !empty(array_filter($item))))) {
                return $value['az'] ?? null;
            }

            return $data;
        }

        return $value['az'] ?? null;
    }
}
