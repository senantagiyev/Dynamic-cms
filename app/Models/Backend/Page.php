<?php

namespace App\Models\Backend;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Z3d0X\FilamentFabricator\Models\Page as BasePage;

class Page extends BasePage
{
    protected $casts = [
        'title' => 'array',
        'blocks' => 'array',
        'seo_title' => 'array',
        'seo_description' => 'array',
        'meta' => 'array',

    ];

   
    public function getTranslatedAttribute($attribute, $locale = null)
    {
        $locale = $locale ?? app()->getLocale();
        $value = $this->$attribute ?? [];

        if (!is_array($value)) {
            return $value;
        }

        if (isset($value[$locale])) {
            $data = $value[$locale];

            if (is_array($data) && empty(array_filter($data, fn($item) => !empty(array_filter($item))))) {
                return $value['az'] ?? null;
            }

            return $data;
        }

        return $value['az'] ?? null;
    }


    public function getPageHeadData(?string $locale = null): array
    {
        $locale = $locale ?? app()->getLocale();

        $pageHead = collect($this->blocks ?? [])
            ->firstWhere('type', 'page-head');

        return [
            'title' => $pageHead['data']['title'][$locale] ??
                $this->getTranslatedAttribute('title', $locale),
            'desc' => $pageHead['data']['desc'][$locale] ??
                $this->getTranslatedAttribute('seo_description', $locale),
            'image' => $pageHead['data']['image'] ?? null,
        ];
    }

    public function getBreadcrumbs(): array
    {
        $breadcrumbs = [];
        $parent = $this->parent;

        while ($parent) {
            $breadcrumbs[] = [
                'title' => $parent->getTranslatedAttribute('title'),
                'url' => $parent->getPageUrl(),
            ];
            $parent = $parent->parent;
        }

        return array_reverse($breadcrumbs);
    }

    public function getPageUrl(): string
    {
        $locale = app()->getLocale();
        return url($locale . '/' . ltrim($this->slug, '/'));
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(static::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(static::class, 'parent_id');
    }

    public function allChildren(): HasMany
    {
        return $this->children()
            ->select('id', 'slug', 'title', 'parent_id')
            ->with('allChildren:id,slug,title,parent_id');
    }
}
