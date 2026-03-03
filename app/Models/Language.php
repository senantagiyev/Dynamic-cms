<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Language extends Model
{
    protected $fillable = [
        'name',
        'code',
        'status',
        'default',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function scopeDefault($query)
    {
        return $query->where('default', true);
    }

    public static function forView(): array
    {
        $languages = static::active()->get();
        $default = static::default()->first();

        return compact('languages', 'default');
    }

    protected static function booted()
    {
        static::saving(function ($language) {
            if ($language->isDirty('default') && $language->default) {
                static::where('id', '!=', $language->id)
                    ->update(['default' => false]);
            }
        });

        static::saved(function ($language) {
            if ($language->wasChanged('default') || $language->wasChanged('status')) {
                if (!static::where('default', true)->exists()) {
                    $azLang = static::where('code', 'az')->first();
                    if ($azLang) {
                        $azLang->update(['default' => true]);
                    }
                }

                if (!static::where('status', true)->exists()) {
                    $azLang = static::where('code', 'az')->first();
                    if ($azLang) {
                        $azLang->update(['status' => true]);
                    }
                }
            }
        });
    }
}