<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * - Courses: what you will learn, requirements and questions and answers for the public course page,
     *   and a switch that makes students work through the content in order.
     * - Students: identity document number and highest qualification, collected at registration.
     */
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->text('outcomes')->nullable();
            $table->text('requirements')->nullable();
            $table->text('faqs')->nullable();
            $table->boolean('is_sequential')->default(false);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->string('id_type', 20)->nullable();
            $table->string('id_number', 60)->nullable();
            $table->string('qualification_level', 40)->nullable();
            $table->string('qualification_institution', 160)->nullable();
            $table->unsignedSmallInteger('qualification_year')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('students', fn (Blueprint $table) => $table->dropColumn(['id_type', 'id_number', 'qualification_level', 'qualification_institution', 'qualification_year']));
        Schema::table('courses', fn (Blueprint $table) => $table->dropColumn(['outcomes', 'requirements', 'faqs', 'is_sequential']));
    }
};
