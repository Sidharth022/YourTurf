<?php

namespace Database\Seeders;

use App\Models\PaymentGatewaySetting;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // General
            ['key' => 'site_name', 'value' => 'YourTurf', 'group' => 'general', 'type' => 'string'],
            ['key' => 'company_name', 'value' => 'SaimanTech', 'group' => 'general', 'type' => 'string'],
            ['key' => 'site_tagline', 'value' => 'Modern Turf Operations & Instant Venue Discovery', 'group' => 'general', 'type' => 'string'],
            ['key' => 'footer_text', 'value' => '© 2026 SaimanTech • YourTurf Platform. All rights reserved.', 'group' => 'general', 'type' => 'string'],

            // Contact
            ['key' => 'contact_email', 'value' => 'support@saimantech.in', 'group' => 'contact', 'type' => 'string'],
            ['key' => 'contact_phone', 'value' => '+91 98250 00112', 'group' => 'contact', 'type' => 'string'],
            ['key' => 'office_address', 'value' => 'SaimanTech HQ, Prahlad Nagar, Ahmedabad, Gujarat 380015', 'group' => 'contact', 'type' => 'text'],

            // Regional
            ['key' => 'currency_code', 'value' => 'INR', 'group' => 'regional', 'type' => 'string'],
            ['key' => 'currency_symbol', 'value' => '₹', 'group' => 'regional', 'type' => 'string'],
            ['key' => 'timezone', 'value' => 'Asia/Kolkata', 'group' => 'regional', 'type' => 'string'],

            // Tax / GST
            ['key' => 'gst_enabled', 'value' => '0', 'group' => 'tax', 'type' => 'boolean'],
            ['key' => 'gst_number', 'value' => '', 'group' => 'tax', 'type' => 'string'],
            ['key' => 'gst_percentage', 'value' => '18', 'group' => 'tax', 'type' => 'number'],

            // Single-Commission & Booking Fee Model (₹49 One-Time Owner Verification)
            ['key' => 'customer_registration_fee', 'value' => '0', 'group' => 'pricing', 'type' => 'number'],
            ['key' => 'owner_signup_verification_fee', 'value' => '49', 'group' => 'pricing', 'type' => 'number'],
            ['key' => 'platform_commission_percent', 'value' => '4', 'group' => 'pricing', 'type' => 'number'],
            ['key' => 'convenience_fee_percent', 'value' => '2.5', 'group' => 'pricing', 'type' => 'number'],
            ['key' => 'min_convenience_fee', 'value' => '25', 'group' => 'pricing', 'type' => 'number'],
            ['key' => 'min_on_arrival_percent', 'value' => '0', 'group' => 'pricing', 'type' => 'number'],
        ];

        foreach ($settings as $item) {
            Setting::firstOrCreate(
                ['key' => $item['key']],
                ['value' => $item['value'], 'group' => $item['group'], 'type' => $item['type']]
            );
        }

        $keyId = config('services.razorpay.key_id') ?: 'rzp_test_demo_saimantech';
        $keySecret = config('services.razorpay.key_secret') ?: 'demo_secret_key_replace_in_admin';
        $webhookSecret = config('services.razorpay.webhook_secret') ?: 'whsec_demo_replace_in_admin';
        $mode = config('services.razorpay.mode') ?: 'test';

        PaymentGatewaySetting::updateOrCreate(
            ['provider' => 'razorpay'],
            [
                'display_name' => 'Razorpay',
                'key_id' => $keyId,
                'key_secret' => $keySecret,
                'webhook_secret' => $webhookSecret,
                'mode' => in_array($mode, ['test', 'live'], true) ? $mode : 'test',
                'is_active' => true,
            ]
        );
    }
}
