<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Coupon codes that reduce what a customer pays, and proof of payment uploaded by customers who pay by bank transfer. */
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('type', 10)->default('percent');
            $table->decimal('value', 10, 2);
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('max_uses')->nullable();
            $table->date('expires_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('coupon_code', 40)->nullable()->index();
            $table->decimal('discount', 10, 2)->default(0);
            $table->string('proof_path')->nullable();
            $table->string('proof_name')->nullable();
            $table->timestamp('proof_uploaded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['coupon_code', 'discount', 'proof_path', 'proof_name', 'proof_uploaded_at']));
        Schema::dropIfExists('coupons');
    }
};
