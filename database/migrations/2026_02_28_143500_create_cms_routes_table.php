<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cms_routes', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('path')->unique();
            $table->string('view');
            $table->foreignId('entity_id')->nullable()->constrained('cms_entities')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->json('config')->nullable();
            $table->timestamps();

            $table->index(['is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_routes');
    }
};
