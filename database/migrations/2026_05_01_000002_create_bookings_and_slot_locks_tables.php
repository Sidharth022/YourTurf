<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_reference', 40)->unique();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('turf_id')->constrained('turfs')->cascadeOnDelete();
            $table->foreignId('ground_id')->nullable()->constrained('grounds')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('turf_category_id')->nullable()->constrained('turf_categories')->nullOnDelete();
            $table->string('sport_name', 100)->nullable();

            $table->date('booking_date')->index();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedSmallInteger('slot_count');
            $table->unsignedSmallInteger('duration_minutes');

            $table->string('customer_name');
            $table->string('customer_email')->nullable();
            $table->string('customer_phone', 30);
            $table->unsignedSmallInteger('player_count')->default(10);
            $table->json('custom_form_answers')->nullable();
            $table->text('notes')->nullable();

            $table->decimal('slots_subtotal', 10, 2)->default(0.00);
            $table->decimal('addons_total', 10, 2)->default(0.00);
            $table->foreignId('coupon_id')->nullable()->constrained('coupons')->nullOnDelete();
            $table->string('coupon_code', 50)->nullable();
            $table->decimal('discount_amount', 10, 2)->default(0.00);
            $table->decimal('tax_amount', 10, 2)->default(0.00);
            $table->decimal('total_amount', 10, 2)->default(0.00);
            $table->decimal('paid_amount', 10, 2)->default(0.00);
            $table->decimal('balance_amount', 10, 2)->default(0.00);

            $table->enum('booking_type', ['online', 'manual'])->default('online');
            $table->enum('payment_option', ['online_full', 'online_advance', 'offline_turf'])->default('online_full');
            $table->enum('payment_status', ['unpaid', 'pending', 'partially_paid', 'paid', 'refunded'])
                ->default('pending')
                ->index();
            $table->enum('status', ['held', 'pending', 'confirmed', 'completed', 'cancelled', 'expired'])
                ->default('held')
                ->index();

            $table->timestamp('hold_expires_at')->nullable()->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['owner_id', 'booking_date', 'status']);
            $table->index(['turf_id', 'starts_at', 'ends_at']);
        });

        Schema::create('booking_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('turf_id')->constrained('turfs')->cascadeOnDelete();
            $table->foreignId('ground_id')->nullable()->constrained('grounds')->nullOnDelete();
            $table->date('slot_date')->index();
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->dateTime('slot_start_at');
            $table->dateTime('slot_end_at');
            $table->decimal('rate', 10, 2);
            $table->string('pricing_rule_label', 120)->nullable();
            $table->enum('status', ['held', 'booked', 'released'])->default('held')->index();
            $table->string('lock_key', 120)->nullable()->unique();
            $table->timestamps();

            $table->index(['turf_id', 'slot_start_at', 'status']);
        });

        Schema::create('booking_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('turf_addon_id')->nullable()->constrained('turf_addons')->nullOnDelete();
            $table->string('addon_name', 150);
            $table->enum('pricing_type', ['per_booking', 'per_slot', 'per_player'])->default('per_booking');
            $table->decimal('unit_price', 10, 2);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('total_price', 10, 2);
            $table->timestamps();
        });

        Schema::create('booking_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('payment_reference', 60)->unique();
            $table->string('gateway_order_id', 100)->nullable();
            $table->string('gateway_payment_id', 100)->nullable();
            $table->decimal('amount', 10, 2);
            $table->enum('method', [
                'razorpay_upi',
                'razorpay_card',
                'razorpay_netbanking',
                'offline_cash',
                'offline_upi',
                'bank_transfer',
            ])->default('razorpay_upi');
            $table->enum('payment_kind', ['advance', 'full', 'balance', 'refund'])->default('full');
            $table->enum('status', ['pending', 'paid', 'failed', 'refunded'])->default('pending')->index();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['owner_id', 'status']);
        });

        Schema::create('turf_slot_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('turf_id')->constrained('turfs')->cascadeOnDelete();
            $table->foreignId('ground_id')->nullable()->constrained('grounds')->nullOnDelete();
            $table->date('block_date')->index();
            $table->boolean('is_full_day')->default(false);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('reason')->default('Owner Maintenance / Private Block');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['turf_id', 'starts_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('turf_slot_blocks');
        Schema::dropIfExists('booking_payments');
        Schema::dropIfExists('booking_addons');
        Schema::dropIfExists('booking_slots');
        Schema::dropIfExists('bookings');
    }
};
