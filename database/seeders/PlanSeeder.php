<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Seed the 3 standard SaimanTech Owner Plans built around:
     * - Base Owner Registration: ₹200
     * - Services Module Add-on: +₹100 (Total ₹300)
     * - Analytics & Leads Module Add-on: +₹300 (Total ₹600)
     * Note: Customer registration is always FREE (₹0).
     */
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Starter Base',
                'slug' => 'starter-base',
                'tagline' => 'Paid Owner Registration + Core Slot Booking',
                'description' => 'Essential onboarding plan for single-turf owners. Covers ₹200 registration, verified turf listing, 24-hour 30-min multi-select slot engine, and offline/online payment tracking.',
                'base_registration_price' => 200.00,
                'services_addon_price' => 0.00,
                'analytics_leads_addon_price' => 0.00,
                'monthly_price' => 200.00,
                'yearly_price' => 2000.00,
                'trial_days' => 0,
                'max_turfs' => 1,
                'max_grounds' => 1,
                'max_staff' => 2,
                'max_services' => 0,
                'services_enabled' => false,
                'analytics_enabled' => false,
                'leads_enabled' => false,
                'custom_forms_enabled' => false,
                'coupons_enabled' => false,
                'whatsapp_enabled' => false,
                'advanced_reports_enabled' => false,
                'highlights' => [
                    '₹200 Base Owner Account Activation',
                    '1 Turf & 1 Ground Listing',
                    '24-Hour / 30-Min Multi-Select Slot Engine',
                    'Booking Calendar & Cash/UPI Ledger',
                    'Up to 2 Staff Accounts & Email Alerts',
                ],
                'is_popular' => false,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Growth Services',
                'slug' => 'growth-services',
                'tagline' => 'Base (₹200) + Services Module (₹100)',
                'description' => 'Designed for multi-sport arenas. Includes everything in Starter Base plus the full Services Module (₹100), custom booking form builder, and promo coupons.',
                'base_registration_price' => 200.00,
                'services_addon_price' => 100.00,
                'analytics_leads_addon_price' => 0.00,
                'monthly_price' => 300.00,
                'yearly_price' => 3000.00,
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
                    'Includes Base Registration (₹200) + Services (₹100)',
                    'Up to 10 Sports / Coaching Services',
                    'Dynamic Booking Form Builder & Submissions',
                    '2 Turfs, 4 Grounds & 5 Staff Accounts',
                    'Promo Coupons (% or Flat ₹ Discounts)',
                ],
                'is_popular' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Pro Scale',
                'slug' => 'pro-scale',
                'tagline' => 'Base (₹200) + Services (₹100) + Analytics & Leads (₹300)',
                'description' => 'Complete SaimanTech Turf Business Suite. Unlocks Financial Analytics, 5-Stage Lead CRM Pipeline with 1-click booking conversion, WhatsApp Cloud API, and unlimited resources.',
                'base_registration_price' => 200.00,
                'services_addon_price' => 100.00,
                'analytics_leads_addon_price' => 300.00,
                'monthly_price' => 600.00,
                'yearly_price' => 6000.00,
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
                    'Includes Base (₹200) + Services (₹100) + Analytics & Leads (₹300)',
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
