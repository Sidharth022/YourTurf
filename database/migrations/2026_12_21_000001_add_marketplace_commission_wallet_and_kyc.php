<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            if (! Schema::hasColumn('plans', 'is_free')) {
                $table->boolean('is_free')->default(false)->after('monthly_price');
            }
            if (! Schema::hasColumn('plans', 'verification_fee')) {
                $table->decimal('verification_fee', 10, 2)->default(0.00)->after('is_free');
            }
            if (! Schema::hasColumn('plans', 'commission_percent')) {
                $table->decimal('commission_percent', 5, 2)->default(0.00)->after('verification_fee');
            }
            if (! Schema::hasColumn('plans', 'convenience_fee_percent')) {
                $table->decimal('convenience_fee_percent', 5, 2)->default(0.00)->after('commission_percent');
            }
            if (! Schema::hasColumn('plans', 'min_convenience_fee')) {
                $table->decimal('min_convenience_fee', 10, 2)->default(0.00)->after('convenience_fee_percent');
            }
            if (! Schema::hasColumn('plans', 'min_on_arrival_percent')) {
                $table->unsignedTinyInteger('min_on_arrival_percent')->default(0)->after('min_convenience_fee');
            }
            if (! Schema::hasColumn('plans', 'auto_approve_turfs')) {
                $table->boolean('auto_approve_turfs')->default(true)->after('min_on_arrival_percent');
            }
        });

        Schema::table('owners', function (Blueprint $table) {
            if (! Schema::hasColumn('owners', 'phone_verified_at')) {
                $table->timestamp('phone_verified_at')->nullable()->after('phone');
            }
            if (! Schema::hasColumn('owners', 'phone_otp_code')) {
                $table->string('phone_otp_code', 255)->nullable()->after('phone_verified_at');
            }
            if (! Schema::hasColumn('owners', 'phone_otp_expires_at')) {
                $table->timestamp('phone_otp_expires_at')->nullable()->after('phone_otp_code');
            }
            if (! Schema::hasColumn('owners', 'verification_fee_paid')) {
                $table->boolean('verification_fee_paid')->default(false)->after('status');
            }
            if (! Schema::hasColumn('owners', 'pan_number')) {
                $table->string('pan_number', 20)->nullable()->after('gst_number');
            }
            if (! Schema::hasColumn('owners', 'bank_account_holder')) {
                $table->string('bank_account_holder', 150)->nullable()->after('pan_number');
            }
            if (! Schema::hasColumn('owners', 'bank_account_number')) {
                $table->text('bank_account_number')->nullable()->after('bank_account_holder');
            }
            if (! Schema::hasColumn('owners', 'bank_ifsc')) {
                $table->string('bank_ifsc', 20)->nullable()->after('bank_account_number');
            }
            if (! Schema::hasColumn('owners', 'upi_id')) {
                $table->string('upi_id', 120)->nullable()->after('bank_ifsc');
            }
            if (! Schema::hasColumn('owners', 'kyc_status')) {
                $table->string('kyc_status', 30)->default('unverified')->after('upi_id')->index();
            }
            if (! Schema::hasColumn('owners', 'kyc_verified_at')) {
                $table->timestamp('kyc_verified_at')->nullable()->after('kyc_status');
            }
            if (! Schema::hasColumn('owners', 'kyc_notes')) {
                $table->string('kyc_notes', 500)->nullable()->after('kyc_verified_at');
            }
        });

        Schema::table('turfs', function (Blueprint $table) {
            if (! Schema::hasColumn('turfs', 'location_fingerprint')) {
                $table->string('location_fingerprint', 255)->nullable()->after('map_link')->index();
            }
            if (! Schema::hasColumn('turfs', 'auto_approved')) {
                $table->boolean('auto_approved')->default(false)->after('status');
            }
        });

        Schema::table('bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('bookings', 'convenience_fee')) {
                $table->decimal('convenience_fee', 10, 2)->default(0.00)->after('tax_amount');
            }
            if (! Schema::hasColumn('bookings', 'commission_percent')) {
                $table->decimal('commission_percent', 5, 2)->default(0.00)->after('convenience_fee');
            }
            if (! Schema::hasColumn('bookings', 'platform_commission')) {
                $table->decimal('platform_commission', 10, 2)->default(0.00)->after('commission_percent');
            }
            if (! Schema::hasColumn('bookings', 'owner_earning')) {
                $table->decimal('owner_earning', 10, 2)->default(0.00)->after('platform_commission');
            }
        });

        Schema::table('booking_payments', function (Blueprint $table) {
            if (! Schema::hasColumn('booking_payments', 'convenience_fee')) {
                $table->decimal('convenience_fee', 10, 2)->default(0.00)->after('amount');
            }
            if (! Schema::hasColumn('booking_payments', 'platform_commission')) {
                $table->decimal('platform_commission', 10, 2)->default(0.00)->after('convenience_fee');
            }
            if (! Schema::hasColumn('booking_payments', 'owner_earning')) {
                $table->decimal('owner_earning', 10, 2)->default(0.00)->after('platform_commission');
            }
        });

        Schema::table('subscription_payments', function (Blueprint $table) {
            if (! Schema::hasColumn('subscription_payments', 'is_verification_fee')) {
                $table->boolean('is_verification_fee')->default(false)->after('payment_type');
            }
        });

        if (! Schema::hasTable('owner_withdrawals')) {
            Schema::create('owner_withdrawals', function (Blueprint $table) {
                $table->id();
                $table->string('withdrawal_reference', 60)->unique();
                $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
                $table->decimal('amount', 12, 2);
                $table->string('status', 30)->default('pending')->index();
                $table->json('bank_snapshot')->nullable();
                $table->string('utr_number', 120)->nullable();
                $table->string('owner_notes', 500)->nullable();
                $table->string('admin_notes', 500)->nullable();
                $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();

                $table->index(['owner_id', 'status']);
            });
        }

        if (! Schema::hasTable('owner_wallet_transactions')) {
            Schema::create('owner_wallet_transactions', function (Blueprint $table) {
                $table->id();
                $table->string('reference', 60)->unique();
                $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
                $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
                $table->foreignId('booking_payment_id')->nullable()->constrained('booking_payments')->nullOnDelete();
                $table->foreignId('booking_refund_id')->nullable()->constrained('booking_refunds')->nullOnDelete();
                $table->foreignId('withdrawal_id')->nullable()->constrained('owner_withdrawals')->nullOnDelete();
                $table->string('type', 40)->index();
                $table->decimal('pending_delta', 12, 2)->default(0.00);
                $table->decimal('available_delta', 12, 2)->default(0.00);
                $table->decimal('gross_amount', 12, 2)->default(0.00);
                $table->decimal('commission_amount', 12, 2)->default(0.00);
                $table->decimal('convenience_fee_amount', 12, 2)->default(0.00);
                $table->timestamp('available_at')->nullable()->index();
                $table->timestamp('released_at')->nullable()->index();
                $table->string('description', 255);
                $table->json('meta')->nullable();
                $table->timestamps();

                $table->index(['owner_id', 'type']);
                $table->index(['booking_payment_id', 'type']);
                $table->index(['booking_refund_id', 'type']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_wallet_transactions');
        Schema::dropIfExists('owner_withdrawals');

        Schema::table('subscription_payments', function (Blueprint $table) {
            if (Schema::hasColumn('subscription_payments', 'is_verification_fee')) {
                $table->dropColumn('is_verification_fee');
            }
        });

        Schema::table('booking_payments', function (Blueprint $table) {
            foreach (['convenience_fee', 'platform_commission', 'owner_earning'] as $col) {
                if (Schema::hasColumn('booking_payments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('bookings', function (Blueprint $table) {
            foreach (['convenience_fee', 'commission_percent', 'platform_commission', 'owner_earning'] as $col) {
                if (Schema::hasColumn('bookings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('turfs', function (Blueprint $table) {
            foreach (['location_fingerprint', 'auto_approved'] as $col) {
                if (Schema::hasColumn('turfs', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('owners', function (Blueprint $table) {
            foreach ([
                'phone_verified_at',
                'phone_otp_code',
                'phone_otp_expires_at',
                'verification_fee_paid',
                'pan_number',
                'bank_account_holder',
                'bank_account_number',
                'bank_ifsc',
                'upi_id',
                'kyc_status',
                'kyc_verified_at',
                'kyc_notes',
            ] as $col) {
                if (Schema::hasColumn('owners', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('plans', function (Blueprint $table) {
            foreach ([
                'is_free',
                'verification_fee',
                'commission_percent',
                'convenience_fee_percent',
                'min_convenience_fee',
                'min_on_arrival_percent',
                'auto_approve_turfs',
            ] as $col) {
                if (Schema::hasColumn('plans', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
