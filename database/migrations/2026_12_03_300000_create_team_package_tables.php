<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Team packages: a company buys a number of seats on a course in one payment, then invites its staff.
     * Each invited person registers as usual; once the office approves them they are enrolled with nothing more to pay.
     */
    public function up(): void
    {
        Schema::create('team_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->unsignedSmallInteger('seats');
            $table->decimal('price', 10, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('team_purchases', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_package_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('seats');
            $table->timestamps();
        });

        Schema::create('team_seats', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->foreignId('team_purchase_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('email', 160);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('team_package_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->foreignId('team_seat_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('applications', fn (Blueprint $table) => $table->dropConstrainedForeignId('team_seat_id'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropConstrainedForeignId('team_package_id'));
        Schema::dropIfExists('team_seats');
        Schema::dropIfExists('team_purchases');
        Schema::dropIfExists('team_packages');
    }
};
