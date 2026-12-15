<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Seed the 3 standard YourTurf (SaimanTech) Owner Plans built around:
     * - Base Owner Registration & Venue Microsite: ₹499
     * - Services & Form Builder Add-on: +₹500 (Total ₹999)
     * - Analytics, Lead CRM & WhatsApp Add-on: +₹1,000 (Total ₹1,999)
     * Yearly billing gives 2 months free (10 x Monthly). Customer registration is always FREE (₹0).
     */
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Starter Base',
                'slug' => 'starter-base',
                'tagline' => 'Paid Owner Activation + Core 24h Slot Booking',
                'description' => 'Essential launch plan for single-turf owners. Covers ₹499 monthly activation, branded venue microsite, 24-hour 30-min multi-select slot engine, and on-arrival deposit protection.',
                'base_registration_price' => 499.00,
                'services_addon_price' => 0.00,
                'analytics_leads_addon_price' => 0.00,
                'monthly_price' => 499.00,
                'yearly_price' => 4990.00,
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
                    '₹499/mo Owner Account & Venue Microsite',
                    '1 Turf & 1 Ground Listing (0% Booking Commission)',
                    '24-Hour / 30-Min Multi-Select Slot Engine',
                    'Booking Calendar, Cash/UPI Ledger & Auto-Renewal',
                    'Up to 2 Staff Accounts & Automated Email Alerts',
                ],
                'is_popular' => false,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Growth Services',
                'slug' => 'growth-services',
                'tagline' => 'Base (₹499) + Services Module (+₹500)',
                'description' => 'Built for growing multi-sport arenas. Includes everything in Starter Base plus custom sports/coaching packages (+₹500), custom booking form builder, and promo coupons.',
                'base_registration_price' => 499.00,
                'services_addon_price' => 500.00,
                'analytics_leads_addon_price' => 0.00,
                'monthly_price' => 999.00,
                'yearly_price' => 9990.00,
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
                    'Includes Base Platform (₹499) + Services Module (+₹500)',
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
                'tagline' => 'Base (₹499) + Services (₹500) + Analytics & Leads (+₹1,000)',
                'description' => 'Complete SaimanTech Turf Business Suite. Unlocks Financial Analytics, 5-Stage Lead CRM Pipeline with 1-click booking conversion, WhatsApp Cloud API, and unlimited venues.',
                'base_registration_price' => 499.00,
                'services_addon_price' => 500.00,
                'analytics_leads_addon_price' => 1000.00,
                'monthly_price' => 1999.00,
                'yearly_price' => 19990.00,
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
                    'Full Suite: Base (₹499) + Services (₹500) + CRM & Analytics (₹1,000)',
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
