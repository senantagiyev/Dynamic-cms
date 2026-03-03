<?php

namespace App\Cms\Services;

use App\Models\Cms\CmsField;

class ValidationCompilerService
{
    /** @param iterable<int, CmsField> $fields */
    public function compile(iterable $fields, string $dataRoot = 'data'): array
    {
        $rules = [];
        $locales = config('cms.locales', ['az', 'en', 'ru']);
        $defaultLocale = (string) config('cms.default_locale', 'az');

        foreach ($fields as $field) {
            if ($field->type === 'json') {
                $this->compileJsonRules($rules, $field, $dataRoot, $locales, $defaultLocale);
                continue;
            }

            $path = $field->type === 'relation' ? "relations.{$field->slug}" : "{$dataRoot}.{$field->slug}";
            $customRules = is_array($field->validation_rules) ? $field->validation_rules : [];

            if ($field->is_translatable) {
                foreach ($locales as $locale) {
                    $fieldRules = $customRules;

                    if ($field->is_required && $locale === $defaultLocale) {
                        $fieldRules[] = 'required';
                    } else {
                        $fieldRules[] = 'nullable';
                    }

                    $rules["{$path}.{$locale}"] = array_values(array_unique($fieldRules));
                }

                continue;
            }

            $fieldRules = $customRules;
            $fieldRules[] = $field->is_required ? 'required' : 'nullable';

            $rules[$path] = array_values(array_unique($fieldRules));
        }

        return $rules;
    }

    private function compileJsonRules(array &$rules, CmsField $field, string $dataRoot, array $locales, string $defaultLocale): void
    {
        $base = "{$dataRoot}.{$field->slug}";
        $jsonFields = is_array($field->options) ? ($field->options['json_fields'] ?? []) : [];
        $isRepeatable = (bool) data_get($field->options, 'json_repeatable', true);

        $rules[$base] = [$field->is_required ? 'required' : 'nullable', 'array'];

        if (!is_array($jsonFields)) {
            return;
        }

        foreach ($jsonFields as $subField) {
            $key = (string) ($subField['key'] ?? '');

            if ($key === '') {
                continue;
            }

            $customRules = is_array($subField['validation_rules'] ?? null) ? $subField['validation_rules'] : [];
            $isRequired = (bool) ($subField['is_required'] ?? false);
            $isTranslatable = (bool) ($subField['is_translatable'] ?? false);
            $path = $isRepeatable ? "{$base}.*.{$key}" : "{$base}.{$key}";

            if ($isTranslatable) {
                foreach ($locales as $locale) {
                    $fieldRules = $customRules;
                    $fieldRules[] = ($isRequired && $locale === $defaultLocale) ? 'required' : 'nullable';
                    $rules["{$path}.{$locale}"] = array_values(array_unique($fieldRules));
                }
                continue;
            }

            $fieldRules = $customRules;
            $fieldRules[] = $isRequired ? 'required' : 'nullable';
            $rules[$path] = array_values(array_unique($fieldRules));
        }
    }
}
