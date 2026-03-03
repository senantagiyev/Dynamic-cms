<?php

return [
    'locales' => ['az', 'en', 'ru'],
    'default_locale' => 'az',

    'cache' => [
        'schema_ttl' => 3600,
        'prefix' => 'cms-schema',
    ],

    'api' => [
        'rate_limiter' => 'cms-api',
        'pagination' => 20,
        'max_pagination' => 100,
    ],

    'field_types' => [
        'text', 'textarea', 'number', 'email', 'password', 'date', 'datetime', 'boolean', 'select', 'radio', 'checkbox',
        'image', 'file', 'gallery',
        'json', 'repeater', 'rich_editor', 'markdown', 'key_value', 'code_editor',
        'relation',
    ],

    'relation_types' => [
        'belongsTo', 'hasOne', 'hasMany', 'manyToMany', 'morphTo', 'morphMany',
    ],
];
