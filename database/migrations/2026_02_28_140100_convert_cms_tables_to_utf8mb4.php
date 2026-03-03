<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $tables = [
            'cms_entities',
            'cms_fields',
            'cms_relations',
            'cms_entries',
            'cms_entry_relations',
            'cms_plugins',
            'cms_revisions',
        ];

        foreach ($tables as $table) {
            DB::statement("ALTER TABLE {$table} CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        }
    }

    public function down(): void
    {
        // no-op
    }
};
