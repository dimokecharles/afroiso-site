<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Quizzes gain a time limit, more question types (true or false, fill in the blank) and marks per question. */
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->unsignedSmallInteger('time_limit')->nullable();
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->string('type', 20)->default('choice');
            $table->unsignedSmallInteger('marks')->default(1);
            // For a fill-in-the-blank question: the accepted answers, separated by |.
            $table->string('accepted', 1000)->nullable();
        });

        // When a student started a timed quiz. One row per student and quiz, removed when the answers are sent.
        Schema::create('quiz_starts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->unique(['quiz_id', 'student_id']);
        });

        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->boolean('timed_out')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('quiz_attempts', fn (Blueprint $table) => $table->dropColumn('timed_out'));
        Schema::dropIfExists('quiz_starts');
        Schema::table('questions', fn (Blueprint $table) => $table->dropColumn(['type', 'marks', 'accepted']));
        Schema::table('quizzes', fn (Blueprint $table) => $table->dropColumn('time_limit'));
    }
};
