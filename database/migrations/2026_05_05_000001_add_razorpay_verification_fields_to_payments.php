<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_payments', function (Blueprint $table) {
            $table->string('gateway_signature', 255)->nullable()->after('gateway_payment_id');
            $table->string('gateway_method', 50)->nullable()->after('method');
            $table->text('failure_reason')->nullable()->after('notes');

            $table->index('gateway_order_id');
            $table->index('gateway_payment_id');
        });

        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->string('razorpay_signature', 255)->nullable()->after('razorpay_payment_id');
            $table->text('failure_reason')->nullable()->after('meta');

            $table->index('razorpay_order_id');
            $table->index('razorpay_payment_id');
        });
    }

    public function down(): void
    {
        Schema::table('booking_payments', function (Blueprint $table) {
            $table->dropIndex(['gateway_order_id']);
            $table->dropIndex(['gateway_payment_id']);
            $table->dropColumn(['gateway_signature', 'gateway_method', 'failure_reason']);
        });

        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->dropIndex(['razorpay_order_id']);
            $table->dropIndex(['razorpay_payment_id']);
            $table->dropColumn(['razorpay_signature', 'failure_reason']);
        });
    }
};
