<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('booking_refunds')) {
            Schema::create('booking_refunds', function (Blueprint $table) {
                $table->id();
                $table->string('refund_reference', 64)->unique();
                $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
                $table->foreignId('booking_payment_id')->nullable()->constrained('booking_payments')->nullOnDelete();
                $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('gateway_payment_id', 120)->nullable()->index();
                $table->string('gateway_refund_id', 120)->nullable()->index();
                $table->decimal('amount', 10, 2);
                $table->string('status', 30)->default('pending')->index(); // pending|processed|failed|manual
                $table->string('reason', 255)->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->json('meta')->nullable();
                $table->timestamps();

                $table->index(['booking_id', 'status']);
                $table->index(['owner_id', 'status']);
            });
        }

        if (! Schema::hasTable('webhook_events')) {
            Schema::create('webhook_events', function (Blueprint $table) {
                $table->id();
                $table->string('provider', 40)->default('razorpay');
                $table->string('event_id', 140)->nullable()->unique();
                $table->string('event_name', 100)->index();
                $table->string('payload_hash', 64)->unique();
                $table->string('status', 30)->default('processed');
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('owners', function (Blueprint $table) {
            if (! Schema::hasColumn('owners', 'pending_plan_id')) {
                $table->foreignId('pending_plan_id')->nullable()->after('status')->constrained('plans')->nullOnDelete();
            }
            if (! Schema::hasColumn('owners', 'pending_billing_cycle')) {
                $table->string('pending_billing_cycle', 20)->nullable()->after('pending_plan_id');
            }
            if (! Schema::hasColumn('owners', 'pending_auto_renew')) {
                $table->boolean('pending_auto_renew')->default(false)->after('pending_billing_cycle');
            }
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            if (! Schema::hasColumn('subscriptions', 'expiry_reminder_sent_at')) {
                $table->timestamp('expiry_reminder_sent_at')->nullable()->after('cancelled_at');
            }
        });

        Schema::table('bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('bookings', 'reminder_sent_at')) {
                $table->timestamp('reminder_sent_at')->nullable()->after('confirmed_at');
            }
        });

        Schema::table('turf_reviews', function (Blueprint $table) {
            if (! Schema::hasColumn('turf_reviews', 'booking_id')) {
                $table->foreignId('booking_id')->nullable()->after('owner_id')->constrained('bookings')->nullOnDelete();
            }
            if (! Schema::hasColumn('turf_reviews', 'is_verified_booking')) {
                $table->boolean('is_verified_booking')->default(false)->after('booking_id')->index();
            }
        });

        Schema::table('coupons', function (Blueprint $table) {
            if (! Schema::hasColumn('coupons', 'per_user_limit')) {
                $table->unsignedInteger('per_user_limit')->nullable()->after('usage_limit');
            }
        });
    }

    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            if (Schema::hasColumn('coupons', 'per_user_limit')) {
                $table->dropColumn('per_user_limit');
            }
        });

        Schema::table('turf_reviews', function (Blueprint $table) {
            if (Schema::hasColumn('turf_reviews', 'booking_id')) {
                $table->dropConstrainedForeignId('booking_id');
            }
            if (Schema::hasColumn('turf_reviews', 'is_verified_booking')) {
                $table->dropColumn('is_verified_booking');
            }
        });

        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasColumn('bookings', 'reminder_sent_at')) {
                $table->dropColumn('reminder_sent_at');
            }
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            if (Schema::hasColumn('subscriptions', 'expiry_reminder_sent_at')) {
                $table->dropColumn('expiry_reminder_sent_at');
            }
        });

        Schema::table('owners', function (Blueprint $table) {
            if (Schema::hasColumn('owners', 'pending_plan_id')) {
                $table->dropConstrainedForeignId('pending_plan_id');
            }
            foreach (['pending_auto_renew', 'pending_billing_cycle'] as $col) {
                if (Schema::hasColumn('owners', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('booking_refunds');
    }
};
