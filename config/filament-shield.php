<?php

return [
    'shield_resource' => [
        'should_register_navigation' => true,
        'slug' => 'roles',
        'navigation_sort' => -1,
        'navigation_badge' => true,
        'navigation_group' => true,
        'is_globally_searchable' => false,
        'show_model_path' => false,
        'is_scoped_to_tenant' => true,
        'cluster' => null,
    ],
    'ignorable_resources' => [
        \App\Filament\Resources\RoleResource::class,
        \App\Filament\Resources\UserResource::class,
        \App\Filament\Resources\ActivityResource::class,
        \App\Filament\Resources\PasswordResource::class,
        \App\Filament\Resources\SettingResource::class,
        \App\Filament\Resources\TranslationResource::class,
        \App\Filament\Resources\AuditLogResource::class,
        \App\Filament\Resources\StopWordResource::class,
        \App\Filament\Resources\LanguageResource::class,        
        
    ],


    'tenant_model' => null,

    'auth_provider_model' => [
        'fqcn' => 'App\\Models\\User',
    ],

    'super_admin' => [
        'enabled' => true,
        'name' => 'super_admin',
        'define_via_gate' => false,
        'intercept_gate' => 'before', // after
    ],

    'panel_user' => [
        'enabled' => true,
        'name' => 'panel_user',
    ],

    'permission_prefixes' => [
        'resource' => [
            'view',
            'create',
            'update',
            'delete',
        ],

        'page' => 'page',
        'widget' => 'widget',
    ],

    'entities' => [
        'pages' => true,
        'widgets' => true,
        'resources' => true,
        'custom_permissions' => false,
    ],

    'generator' => [
        'option' => 'policies_and_permissions',
        'policy_directory' => 'Policies',
        'policy_namespace' => 'Policies',
    ],

    'exclude' => [
        'enabled' => true,

        'pages' => [
            'Dashboard',
        ],

        'widgets' => [
            'AccountWidget',
            'FilamentInfoWidget',
        ],

        'resources' => [
            'RoleResource',
            'UserResource',
            'PasswordResource',
            'ActivityResource',
            'AuditLogResource',
            'SettingResource',
            'StopWordResource',
            'LanguageResource',
            'TranslationResource'
        ],
    ],

    'discovery' => [
        'discover_all_resources' => true,
        'discover_all_widgets' => false,
        'discover_all_pages' => false,
    ],

    'register_role_policy' => [
        'enabled' => true,
    ],

];
