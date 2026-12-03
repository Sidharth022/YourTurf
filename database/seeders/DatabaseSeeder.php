<?php

namespace Database\Seeders;

use App\Models\Owner;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed baseline roles, settings, 3 SaaS pricing plans, and demo accounts.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            SettingSeeder::class,
            PlanSeeder::class,
        ]);

        User::firstOrCreate(
            ['email' => 'admin@turfsaas.test'],
            [
                'name' => 'Platform Admin',
                'phone' => '9000000001',
                'role' => 'admin',
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );

        $ownerUser = User::firstOrCreate(
            ['email' => 'owner@turfsaas.test'],
            [
                'name' => 'Vikram Patel',
                'phone' => '9000000002',
                'role' => 'owner',
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );

        $owner = Owner::firstOrCreate(
            ['user_id' => $ownerUser->id],
            [
                'business_name' => 'GreenField Sports Arena',
                'slug' => 'greenfield-sports-arena',
                'email' => 'owner@turfsaas.test',
                'phone' => '9000000002',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'status' => 'active',
            ]
        );

        $growthPlan = Plan::where('slug', 'growth-services')->first() ?? Plan::first();
        if ($growthPlan && ! $owner->subscriptions()->exists()) {
            $sub = Subscription::create([
                'owner_id' => $owner->id,
                'plan_id' => $growthPlan->id,
                'billing_cycle' => 'monthly',
                'status' => 'active',
                'amount_paid' => $growthPlan->monthly_price,
                'starts_at' => now()->subDays(5),
                'ends_at' => now()->addDays(25),
                'notes' => 'Seeded demo active Growth Services subscription',
            ]);

            SubscriptionPayment::firstOrCreate(
                ['invoice_number' => 'INV-2026-1001'],
                [
                    'owner_id' => $owner->id,
                    'subscription_id' => $sub->id,
                    'plan_id' => $growthPlan->id,
                    'transaction_id' => 'TXN-SEED-1001',
                    'razorpay_order_id' => 'order_seed_1001',
                    'razorpay_payment_id' => 'pay_seed_1001',
                    'amount' => $growthPlan->monthly_price,
                    'gst_amount' => 0,
                    'total_amount' => $growthPlan->monthly_price,
                    'currency' => 'INR',
                    'payment_method' => 'razorpay_upi',
                    'payment_type' => 'registration',
                    'status' => 'paid',
                    'paid_at' => now()->subDays(5),
                ]
            );
        }

        User::firstOrCreate(
            ['email' => 'customer@turfsaas.test'],
            [
                'name' => 'Priya Mehta',
                'phone' => '9000000003',
                'role' => 'customer',
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );

        $this->call([
            OwnerDemoSeeder::class,
            CustomerDemoSeeder::class,
            BookingDemoSeeder::class,
        ]);
    }
}
