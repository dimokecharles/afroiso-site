<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Registration confirms the student's email address with a six-digit code before the application reaches the office. */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->timestamp('email_verified_at')->nullable();
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->string('verify_code')->nullable();
            $table->timestamp('verify_expires_at')->nullable();
            $table->unsignedTinyInteger('verify_attempts')->default(0);
            $table->timestamp('verify_sent_at')->nullable();
        });

        // Students who registered before this step are treated as confirmed.
        DB::table('students')->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('applications', fn (Blueprint $table) => $table->dropColumn(['verify_code', 'verify_expires_at', 'verify_attempts', 'verify_sent_at']));
        Schema::table('students', fn (Blueprint $table) => $table->dropColumn('email_verified_at'));
    }
};
