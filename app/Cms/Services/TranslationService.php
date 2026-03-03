<?php

namespace App\Cms\Services;

class TranslationService
{
    public function locales(): array
    {
        return config('cms.locales', ['az', 'en', 'ru']);
    }

    public function defaultLocale(): string
    {
        return (string) config('cms.default_locale', 'az');
    }

    public function normalizeTranslatable(mixed $value): array
    {
        if (!is_array($value)) {
            $value = [$this->defaultLocale() => (string) $value];
        }

        $normalized = [];

        foreach ($this->locales() as $locale) {
            $normalized[$locale] = array_key_exists($locale, $value) ? $value[$locale] : null;
        }

        return $normalized;
    }

    public function resolveLocaleValue(mixed $value, ?string $locale = null): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        $locale ??= request()->query('locale', app()->getLocale());

        return $value[$locale] ?? $value[$this->defaultLocale()] ?? reset($value);
    }
}
