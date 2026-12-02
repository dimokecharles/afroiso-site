<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Blog articles, people who asked for news by email, and quotes from clients and learners. */
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('excerpt', 300)->nullable();
            $table->longText('body');
            $table->string('cover_path')->nullable();
            $table->string('author', 120)->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();   // a date in the future keeps the article hidden until then
            $table->timestamps();
        });

        Schema::create('subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email', 160)->unique();
            $table->string('token', 64)->unique();           // in the unsubscribe link
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('role', 160)->nullable();         // job title and company, or the course they took
            $table->text('quote');
            $table->string('photo_path')->nullable();
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('subscribers');
        Schema::dropIfExists('posts');
    }
};
