<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StopWord extends Model
{
    protected $fillable = ['words'];

    protected $casts = [
        'words' => 'array',
    ];

    /**
     * Hazırkı dilə görə stopWords qaytarır.
     */
    public static function getForLocale(string $locale): array
    {
        $items = self::all();

        $words = [];

        foreach ($items as $item) {
            $word = $item->words[$locale] ?? null;
            if (!empty($word)) {
                $words[] = trim($word);
            }
        }

        return $words;
    }


}
