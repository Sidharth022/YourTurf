<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            if (! Schema::hasColumn('plans', 'razorpay_monthly_plan_id')) {
                $table->string('razorpay_monthly_plan_id', 120)->nullable()->after('yearly_price')->index();
            }
            if (! Schema::hasColumn('plans', 'razorpay_yearly_plan_id')) {
                $table->string('razorpay_yearly_plan_id', 120)->nullable()->after('razorpay_monthly_plan_id')->index();
            }
            if (! Schema::hasColumn('plans', 'razorpay_synced_at')) {
                $table->timestamp('razorpay_synced_at')->nullable()->after('razorpay_yearly_plan_id');
            }
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            if (! Schema::hasColumn('subscriptions', 'razorpay_subscription_id')) {
                $table->string('razorpay_subscription_id', 120)->nullable()->after('plan_id')->index();
            }
            if (! Schema::hasColumn('subscriptions', 'razorpay_plan_id')) {
                $table->string('razorpay_plan_id', 120)->nullable()->after('razorpay_subscription_id');
            }
            if (! Schema::hasColumn('subscriptions', 'razorpay_short_url')) {
                $table->string('razorpay_short_url', 255)->nullable()->after('razorpay_plan_id');
            }
            if (! Schema::hasColumn('subscriptions', 'auto_renew')) {
                $table->boolean('auto_renew')->default(false)->after('billing_cycle')->index();
            }
            if (! Schema::hasColumn('subscriptions', 'next_billing_at')) {
                $table->timestamp('next_billing_at')->nullable()->after('ends_at');
            }
            if (! Schema::hasColumn('subscriptions', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable()->after('next_billing_at');
            }
        });

        Schema::table('subscription_payments', function (Blueprint $table) {
            if (! Schema::hasColumn('subscription_payments', 'razorpay_subscription_id')) {
                $table->string('razorpay_subscription_id', 120)->nullable()->after('razorpay_order_id')->index();
            }
            if (! Schema::hasColumn('subscription_payments', 'razorpay_invoice_id')) {
                $table->string('razorpay_invoice_id', 120)->nullable()->after('razorpay_subscription_id');
            }
        });

        // Upgrade legacy seeded plans & pricing settings in live databases safely
        $settingUpgrades = [
            'owner_registration_fee' => ['old' => '200', 'new' => '499'],
            'services_module_price' => ['old' => '100', 'new' => '500'],
            'analytics_leads_module_price' => ['old' => '300', 'new' => '1000'],
        ];

        foreach ($settingUpgrades as $key => $map) {
            DB::table('settings')
                ->where('key', $key)
                ->where('value', $map['old'])
                ->update(['value' => $map['new'], 'updated_at' => now()]);
        }

        DB::table('plans')
            ->where('slug', 'starter-base')
            ->where('monthly_price', '<', 499)
            ->update([
                'tagline' => 'Paid Owner Activation + Core 24h Slot Booking',
                'base_registration_price' => 499.00,
                'services_addon_price' => 0.00,
                'analytics_leads_addon_price' => 0.00,
                'monthly_price' => 499.00,
                'yearly_price' => 4990.00,
                'razorpay_monthly_plan_id' => null,
                'razorpay_yearly_plan_id' => null,
                'updated_at' => now(),
            ]);

        DB::table('plans')
            ->where('slug', 'growth-services')
            ->where('monthly_price', '<', 999)
            ->update([
                'tagline' => 'Base (₹499) + Services Module (+₹500)',
                'base_registration_price' => 499.00,
                'services_addon_price' => 500.00,
                'analytics_leads_addon_price' => 0.00,
                'monthly_price' => 999.00,
                'yearly_price' => 9990.00,
                'razorpay_monthly_plan_id' => null,
                'razorpay_yearly_plan_id' => null,
                'updated_at' => now(),
            ]);

        DB::table('plans')
            ->where('slug', 'pro-scale')
            ->where('monthly_price', '<', 1999)
            ->update([
                'tagline' => 'Base (₹499) + Services (₹500) + Analytics & Leads (₹1,000)',
                'base_registration_price' => 499.00,
                'services_addon_price' => 500.00,
                'analytics_leads_addon_price' => 1000.00,
                'monthly_price' => 1999.00,
                'yearly_price' => 19990.00,
                'razorpay_monthly_plan_id' => null,
                'razorpay_yearly_plan_id' => null,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            foreach (['razorpay_invoice_id', 'razorpay_subscription_id'] as $col) {
                if (Schema::hasColumn('subscription_payments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            foreach (['cancelled_at', 'next_billing_at', 'auto_renew', 'razorpay_short_url', 'razorpay_plan_id', 'razorpay_subscription_id'] as $col) {
                if (Schema::hasColumn('subscriptions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('plans', function (Blueprint $table) {
            foreach (['razorpay_synced_at', 'razorpay_yearly_plan_id', 'razorpay_monthly_plan_id'] as $col) {
                if (Schema::hasColumn('plans', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
