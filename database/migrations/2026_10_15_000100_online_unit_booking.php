<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 11 — online unit booking on each tenant's public site:
 * units gain online publishing, deposit terms, floor-plan position and
 * 360-ready tour image slots; reservations gain online buyer details,
 * deposit tracking and a timed hold.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->boolean('published_online')->default(true);
            $table->decimal('deposit_percent', 5, 2)->default(5);
            $table->decimal('deposit_amount', 14, 2)->nullable(); // overrides percent when set
            $table->unsignedSmallInteger('plan_x')->nullable();   // floor-plan grid column
            $table->unsignedSmallInteger('plan_y')->nullable();   // floor-plan grid row
            $table->json('tour_images')->nullable();              // [{url, caption, is_360}]
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->string('source', 20)->default('erp'); // erp|online
            $table->string('buyer_name')->nullable();
            $table->string('buyer_phone', 40)->nullable();
            $table->string('buyer_email')->nullable();
            $table->decimal('deposit_amount', 14, 2)->default(0);
            $table->string('deposit_status', 20)->default('unpaid'); // unpaid|paid|refunded
            $table->string('payment_reference')->nullable();
            $table->string('payment_method', 30)->nullable();
            $table->timestamp('deposit_paid_at')->nullable();
            $table->timestamp('hold_expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn(['source', 'buyer_name', 'buyer_phone', 'buyer_email', 'deposit_amount',
                'deposit_status', 'payment_reference', 'payment_method', 'deposit_paid_at', 'hold_expires_at']);
        });
        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn(['published_online', 'deposit_percent', 'deposit_amount', 'plan_x', 'plan_y', 'tour_images']);
        });
    }
};
