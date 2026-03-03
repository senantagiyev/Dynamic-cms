<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cms_entities', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('icon')->nullable();
            $table->json('config')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('cms_fields', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('entity_id')->constrained('cms_entities')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('type');
            $table->boolean('is_required')->default(false);
            $table->boolean('is_translatable')->default(false);
            $table->json('default_value')->nullable();
            $table->json('placeholder')->nullable();
            $table->json('validation_rules')->nullable();
            $table->json('options')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['entity_id', 'slug']);
            $table->index(['entity_id', 'sort_order']);
        });

        Schema::create('cms_relations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('entity_id')->constrained('cms_entities')->cascadeOnDelete();
            $table->foreignId('field_id')->constrained('cms_fields')->cascadeOnDelete();
            $table->string('relation_type');
            $table->foreignId('target_entity_id')->constrained('cms_entities')->cascadeOnDelete();
            $table->string('display_field_slug')->default('id');
            $table->json('config')->nullable();
            $table->timestamps();

            $table->index(['entity_id', 'target_entity_id']);
        });

        Schema::create('cms_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('entity_id')->constrained('cms_entities')->cascadeOnDelete();
            $table->json('data')->nullable();
            $table->string('status')->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['entity_id', 'status', 'created_at']);
        });

        Schema::create('cms_entry_relations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('entry_id')->constrained('cms_entries')->cascadeOnDelete();
            $table->foreignId('relation_field_id')->constrained('cms_fields')->cascadeOnDelete();
            $table->foreignId('target_entry_id')->constrained('cms_entries')->cascadeOnDelete();
            $table->unsignedInteger('position')->nullable();
            $table->string('morph_type')->nullable();
            $table->timestamps();

            $table->index(['entry_id', 'relation_field_id']);
            $table->index(['target_entry_id']);
        });

        Schema::create('cms_plugins', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('version')->default('1.0.0');
            $table->boolean('is_enabled')->default(false);
            $table->json('config')->nullable();
            $table->timestamps();
        });

        Schema::create('cms_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('entry_id')->constrained('cms_entries')->cascadeOnDelete();
            $table->json('snapshot');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('change_note')->nullable();
            $table->timestamps();

            $table->index(['entry_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_revisions');
        Schema::dropIfExists('cms_plugins');
        Schema::dropIfExists('cms_entry_relations');
        Schema::dropIfExists('cms_entries');
        Schema::dropIfExists('cms_relations');
        Schema::dropIfExists('cms_fields');
        Schema::dropIfExists('cms_entities');
    }
};
