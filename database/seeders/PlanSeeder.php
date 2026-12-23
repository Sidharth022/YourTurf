<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Seed the 3 standard YourTurf (SaimanTech) Owner Plans under the Step-Down Commission Model:
     * - Free Starter: ₹0/mo subscription + ₹49 one-time anti-spam verification, 4% commission
     * - Growth Services: ₹999/mo, 1.5% step-down commission + Services, Form Builder & Coupons
     * - Pro Scale: ₹2,499/mo, 0% commission (keep 100%) + Analytics, Lead CRM & WhatsApp
     * Yearly billing gives 2 months free (10 x Monthly). Customer registration is always FREE (₹0).
     */
    public function run(): void
    {
        // Retire legacy ₹499 Starter Base tier while preserving existing subscription FK history
        Plan::where('slug', 'starter-base')->update([
            'is_active' => false,
            'is_popular' => false,
        ]);

        $plans = [
            [
                'name' => 'Free Starter',
                'slug' => 'free-starter',
                'tagline' => '₹0/mo + 4% Commission • Verified Auto-Publish (1st Turf Free)',
                'description' => 'Launch your first turf online with ₹0 monthly subscription. Includes a branded venue website, 24-hour 30-min slot booking, Razorpay checkout, and a 2-bucket Owner Payout Wallet.',
                'base_registration_price' => 0.00,
                'services_addon_price' => 0.00,
                'analytics_leads_addon_price' => 0.00,
                'monthly_price' => 0.00,
                'yearly_price' => 0.00,
                'is_free' => true,
                'verification_fee' => 49.00,
                'commission_percent' => 4.00,
                'convenience_fee_percent' => 2.50,
                'min_convenience_fee' => 25.00,
                'min_on_arrival_percent' => 20,
                'auto_approve_turfs' => true,
                'trial_days' => 0,
                'max_turfs' => 1,
                'max_grounds' => 1,
                'max_staff' => 1,
                'max_services' => 0,
                'services_enabled' => false,
                'analytics_enabled' => false,
                'leads_enabled' => false,
                'custom_forms_enabled' => false,
                'coupons_enabled' => false,
                'whatsapp_enabled' => false,
                'advanced_reports_enabled' => false,
                'highlights' => [
                    '₹0/mo Subscription (₹49 One-Time Anti-Spam Verification)',
                    '1 Turf & 1 Ground • Auto-Published After Mobile Verification',
                    'Central Razorpay Checkout + Owner Payout Wallet (Withdraw to Bank)',
                    '4% Platform Commission + 20% Min On-Arrival Online Token',
                    '24-Hour / 30-Min Slot Engine & Calendar Management',
                ],
                'is_popular' => false,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Growth Services',
                'slug' => 'growth-services',
                'tagline' => '1.5% Commission • Multi-Turf (2) + Services, Forms & Coupons',
                'description' => 'Built for growing multi-sport arenas. Cuts commission from 4% down to 1.5%, removes customer checkout fees, and unlocks 2 turfs, 4 grounds, custom sports/coaching packages, custom booking form builder, and promo coupons.',
                'base_registration_price' => 499.00,
                'services_addon_price' => 500.00,
                'analytics_leads_addon_price' => 0.00,
                'monthly_price' => 999.00,
                'yearly_price' => 9990.00,
                'is_free' => false,
                'verification_fee' => 0.00,
                'commission_percent' => 1.50,
                'convenience_fee_percent' => 0.00,
                'min_convenience_fee' => 0.00,
                'min_on_arrival_percent' => 0,
                'auto_approve_turfs' => true,
                'trial_days' => 0,
                'max_turfs' => 2,
                'max_grounds' => 4,
                'max_staff' => 5,
                'max_services' => 10,
                'services_enabled' => true,
                'analytics_enabled' => false,
                'leads_enabled' => false,
                'custom_forms_enabled' => true,
                'coupons_enabled' => true,
                'whatsapp_enabled' => false,
                'advanced_reports_enabled' => false,
                'highlights' => [
                    '1.5% Step-Down Commission (Save 62% vs Free) + 0% Customer Fee',
                    'Up to 10 Sports / Coaching & Event Services',
                    'Dynamic Booking Form Builder & Enquiry Inbox',
                    '2 Turfs, 4 Grounds & 5 Staff Accounts',
                    'Promo Coupons (% or Flat ₹ Discounts) + Auto-Renew',
                ],
                'is_popular' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Pro Scale',
                'slug' => 'pro-scale',
                'tagline' => '0% Commission • Unlimited Turfs + Analytics, CRM & WhatsApp',
                'description' => 'Complete SaimanTech Turf Business Suite. The only tier with 0% booking commission — keep 100% of every rupee, plus Financial Analytics, 5-Stage Lead CRM Pipeline with 1-click booking conversion, WhatsApp Cloud API, and unlimited venues.',
                'base_registration_price' => 499.00,
                'services_addon_price' => 500.00,
                'analytics_leads_addon_price' => 1500.00,
                'monthly_price' => 2499.00,
                'yearly_price' => 24990.00,
                'is_free' => false,
                'verification_fee' => 0.00,
                'commission_percent' => 0.00,
                'convenience_fee_percent' => 0.00,
                'min_convenience_fee' => 0.00,
                'min_on_arrival_percent' => 0,
                'auto_approve_turfs' => true,
                'trial_days' => 0,
                'max_turfs' => -1,
                'max_grounds' => -1,
                'max_staff' => -1,
                'max_services' => -1,
                'services_enabled' => true,
                'analytics_enabled' => true,
                'leads_enabled' => true,
                'custom_forms_enabled' => true,
                'coupons_enabled' => true,
                'whatsapp_enabled' => true,
                'advanced_reports_enabled' => true,
                'highlights' => [
                    '0% Platform Commission — Keep 100% of Every Booking',
                    'Revenue Analytics & Financial CSV Reports',
                    '5-Stage Lead CRM + 1-Click Convert to Booking',
                    'WhatsApp Cloud API Automated Notifications',
                    'Unlimited Turfs, Grounds, Services & Staff',
                ],
                'is_popular' => false,
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan);
        }
    }
}
