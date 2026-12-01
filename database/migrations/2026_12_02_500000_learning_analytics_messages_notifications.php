<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The last pieces of Phase 2: learning analytics, student messages in the message box, announcements and reminders. */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // When the student last used the portal: drives "active students" and the reminder to come back.
            $table->timestamp('last_seen_at')->nullable();
            $table->boolean('notify_email')->default(true);
            $table->timestamp('last_reminded_at')->nullable();
            $table->timestamp('announcements_read_at')->nullable();
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->timestamp('payment_reminded_at')->nullable();
        });

        // A conversation started by a student in the portal sits in the message box with the website enquiries.
        Schema::table('enquiries', function (Blueprint $table) {
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('body');
            $table->unsignedInteger('emailed_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('student_id');
            $table->dropConstrainedForeignId('course_id');
        });
        Schema::table('applications', fn (Blueprint $table) => $table->dropColumn('payment_reminded_at'));
        Schema::table('students', fn (Blueprint $table) => $table->dropColumn(['last_seen_at', 'notify_email', 'last_reminded_at', 'announcements_read_at']));
    }
};
