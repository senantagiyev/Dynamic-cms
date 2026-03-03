<?php

namespace App\Models\Backend;

use Illuminate\Database\Eloquent\Model;

class Translation extends Model
{
    protected $table = 'translations';

    protected $fillable = ['key', 'value'];

    protected $casts = [
        'value' => 'array',
    ];

    public $timestamps = true;

    /**
     * Get the translation value by key.
     *
     * @param string $key
     * @return mixed
     */
    public static function getValueByKey(string $key)
    {
        return self::where('key', $key)->value('value');
    }
}
