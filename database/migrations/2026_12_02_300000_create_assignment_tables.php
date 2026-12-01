<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Assignments: the student uploads their work and a facilitator marks it and gives feedback.
     * Facilitators are staff logins with the "facilitator" role, linked to the courses they mark.
     */
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('module_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->longText('instructions')->nullable();
            $table->unsignedSmallInteger('max_mark')->default(100);
            $table->unsignedTinyInteger('pass_mark')->default(50);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('original_name');
            $table->string('path');
            $table->string('mime', 150)->nullable();
            $table->unsignedInteger('size')->default(0);
            $table->text('comment')->nullable();
            $table->string('status', 20)->default('submitted')->index();
            $table->unsignedSmallInteger('mark')->nullable();
            $table->text('feedback')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('marked_at')->nullable();
            $table->timestamps();
            $table->index(['assignment_id', 'student_id']);
        });

        Schema::create('course_facilitator', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unique(['course_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_facilitator');
        Schema::dropIfExists('submissions');
        Schema::dropIfExists('assignments');
    }
};
