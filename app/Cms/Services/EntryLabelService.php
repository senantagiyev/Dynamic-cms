<?php

namespace App\Cms\Services;

use App\Models\Cms\CmsEntry;

class EntryLabelService
{
    public function __construct(private readonly TranslationService $translations)
    {
    }

    public function make(CmsEntry $entry, ?string $preferredKey = null): string
    {
        $candidates = array_values(array_filter([
            $preferredKey,
            'title',
            'name',
            'label',
            'slug',
        ]));

        foreach ($candidates as $key) {
            $value = data_get($entry->data, $key);

            if (is_array($value)) {
                $value = $this->translations->resolveLocaleValue($value);
            }

            if (filled($value)) {
                return (string) $value;
            }
        }

        return '#' . $entry->id;
    }
}
