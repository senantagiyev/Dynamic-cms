<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->json('title');                
            $table->json('short_text')->nullable(); 
            $table->json('content');             
            $table->string('main_image');         
            $table->json('slider_images');       
            $table->string('video_url')->nullable(); 
            $table->unsignedBigInteger('category_id'); 
            $table->date('published_at');         
            $table->integer('ordering')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('category_id')->references('id')->on('media_categories')->cascadeOnDelete()->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
