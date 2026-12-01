<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** A course can run several times. Each run is an intake with its own dates, and optionally its own fee and number of seats. */
    public function up(): void
    {
        Schema::create('intakes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->decimal('fee', 10, 2)->nullable();
            $table->unsignedInteger('seats')->nullable();
            $table->boolean('is_open')->default(true);
            $table->timestamps();
            $table->index(['course_id', 'starts_on']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('intake_id')->nullable()->constrained()->nullOnDelete();
        });

        // Every course that already has a start date gets that date as its first intake.
        foreach (DB::table('courses')->whereNotNull('start_date')->get(['id', 'start_date']) as $course) {
            DB::table('intakes')->insert([
                'course_id' => $course->id,
                'starts_on' => $course->start_date,
                'is_open' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropConstrainedForeignId('intake_id'));
        Schema::dropIfExists('intakes');
    }
};
