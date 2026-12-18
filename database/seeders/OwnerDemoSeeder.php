<?php

namespace Database\Seeders;

use App\Http\Controllers\Owner\FormBuilderController;
use App\Models\CommunicationLog;
use App\Models\Coupon;
use App\Models\CustomForm;
use App\Models\FormSubmission;
use App\Models\Ground;
use App\Models\Lead;
use App\Models\LeadNote;
use App\Models\Owner;
use App\Models\OwnerCommunicationSetting;
use App\Models\Plan;
use App\Models\Service;
use App\Models\StaffAttendance;
use App\Models\StaffMember;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Turf;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class OwnerDemoSeeder extends Seeder
{
    public function run(): void
    {
        $owner = Owner::where('slug', 'greenfield-sports-arena')->first();
        if ($owner) {
            $this->seedGreenfieldWorkspace($owner);
        }

        // Seed a second Owner account on Pro Scale (₹600) so Leads CRM, Analytics, and WhatsApp are immediately testable.
        $proUser = User::firstOrCreate(
            ['email' => 'pro@turfsaas.test'],
            [
                'name' => 'Karan Malhotra',
                'phone' => '9000000004',
                'role' => 'owner',
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );

        $proOwner = Owner::firstOrCreate(
            ['user_id' => $proUser->id],
            [
                'business_name' => 'Apex 7v7 Sports Hub',
                'slug' => 'apex-7v7-sports-hub',
                'email' => 'pro@turfsaas.test',
                'phone' => '9000000004',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'address' => 'Plot 18, Andheri West, Mumbai 400053',
                'gst_number' => '27AABCA9876M1Z2',
                'status' => 'active',
            ]
        );

        $proPlan = Plan::where('slug', 'pro-scale')->first();
        if ($proPlan && ! $proOwner->subscriptions()->exists()) {
            $sub = Subscription::create([
                'owner_id' => $proOwner->id,
                'plan_id' => $proPlan->id,
                'billing_cycle' => 'monthly',
                'status' => 'active',
                'amount_paid' => $proPlan->monthly_price,
                'starts_at' => now()->subDays(3),
                'ends_at' => now()->addDays(27),
                'notes' => 'Seeded Pro Scale ₹1,999 subscription',
            ]);

            SubscriptionPayment::firstOrCreate(
                ['invoice_number' => 'INV-2026-1002'],
                [
                    'owner_id' => $proOwner->id,
                    'subscription_id' => $sub->id,
                    'plan_id' => $proPlan->id,
                    'transaction_id' => 'TXN-SEED-1002',
                    'razorpay_order_id' => 'order_seed_1002',
                    'razorpay_payment_id' => 'pay_seed_1002',
                    'amount' => $proPlan->monthly_price,
                    'gst_amount' => 0,
                    'total_amount' => $proPlan->monthly_price,
                    'currency' => 'INR',
                    'payment_method' => 'razorpay_upi',
                    'payment_type' => 'registration',
                    'status' => 'paid',
                    'paid_at' => now()->subDays(3),
                ]
            );
        }

        $this->seedProWorkspace($proOwner, $proUser);
    }

    protected function seedGreenfieldWorkspace(Owner $owner): void
    {
        $turf1 = Turf::firstOrCreate(
            ['slug' => 'greenfield-sindhu-bhavan'],
            [
                'owner_id' => $owner->id,
                'name' => 'GreenField Sports Arena',
                'tagline' => 'FIFA-grade Box Cricket & 7v7 Football Turf',
                'description' => 'FIFA-certified 50mm monofilament artificial grass with floodlights and dugout seating.',
                'address' => 'Plot 42, Sindhu Bhavan Road, Bodakdev',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'pincode' => '380054',
                'ground_type' => 'Artificial Grass',
                'capacity' => 18,
                'sports' => ['Box Cricket', 'Football 7v7'],
                'amenities' => ['Floodlights', 'Parking', 'Washroom', 'Drinking Water'],
                'open_247' => false,
                'weekly_hours' => Turf::defaultWeeklyHours(),
                'closed_dates' => [['date' => now()->addDays(20)->toDateString(), 'reason' => 'Annual Lighting Maintenance']],
                'base_rate_30min' => 800,
                'peak_rate_30min' => 1200,
                'weekend_rate_30min' => 1000,
                'peak_start_hour' => 18,
                'peak_end_hour' => 22,
                'advance_percent' => 50,
                'on_arrival_min_percent' => 10,
                'cancellation_hours' => 4,
                'max_advance_days' => 30,
                'min_slots' => 2,
                'auto_confirm' => true,
                'wizard_step' => 6,
                'is_draft' => false,
                'status' => 'approved',
                'banner_title' => 'GreenField Floodlit Sports Arena',
                'banner_subtitle' => 'FIFA-grade artificial grass in Sindhu Bhavan with instant 30-min slot booking.',
                'banner_image' => 'images/turf-hero-pitch.jpg',
                'primary_color' => '#0F7B56',
                'secondary_color' => '#0D1912',
                'gallery_images' => [
                    'images/turf-hero-pitch.jpg',
                    'images/turf-cricket-arena.jpg',
                    'images/turf-football-club.jpg',
                ],
                'contact_email' => 'bookings@greenfieldsports.test',
                'contact_phone' => '+91 98250 11223',
                'social_links' => [
                    'instagram' => 'https://instagram.com/greenfieldsportsarena',
                    'facebook' => 'https://facebook.com/greenfieldsportsarena',
                    'youtube' => 'https://youtube.com/@greenfieldsportsarena',
                    'whatsapp' => '919825011223',
                ],
            ]
        );

        if (blank($turf1->banner_title)) {
            $turf1->update([
                'banner_title' => 'GreenField Floodlit Sports Arena',
                'banner_subtitle' => 'FIFA-grade artificial grass in Sindhu Bhavan with instant 30-min slot booking.',
                'banner_image' => $turf1->banner_image ?: 'images/turf-hero-pitch.jpg',
                'primary_color' => $turf1->primary_color ?: '#0F7B56',
                'secondary_color' => $turf1->secondary_color ?: '#0D1912',
                'gallery_images' => $turf1->gallery_images ?: [
                    'images/turf-hero-pitch.jpg',
                    'images/turf-cricket-arena.jpg',
                    'images/turf-football-club.jpg',
                ],
                'contact_email' => $turf1->contact_email ?: 'bookings@greenfieldsports.test',
                'contact_phone' => $turf1->contact_phone ?: '+91 98250 11223',
                'social_links' => $turf1->social_links ?: [
                    'instagram' => 'https://instagram.com/greenfieldsportsarena',
                    'facebook' => 'https://facebook.com/greenfieldsportsarena',
                    'youtube' => 'https://youtube.com/@greenfieldsportsarena',
                    'whatsapp' => '919825011223',
                ],
            ]);
        }

        $turf2 = Turf::firstOrCreate(
            ['slug' => 'bopal-pro-cricket-ground'],
            [
                'owner_id' => $owner->id,
                'name' => 'Bopal Pro Cricket Ground',
                'tagline' => 'High-net Box Cricket Arena in South Bopal',
                'address' => 'Near Gala Gymkhana Road, South Bopal',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'pincode' => '380058',
                'ground_type' => 'Hybrid Turf',
                'capacity' => 16,
                'sports' => ['Box Cricket', 'Football 5v5'],
                'amenities' => ['Floodlights', 'Parking', 'Drinking Water'],
                'open_247' => false,
                'weekly_hours' => Turf::defaultWeeklyHours(),
                'closed_dates' => [],
                'base_rate_30min' => 700,
                'peak_rate_30min' => 1000,
                'weekend_rate_30min' => 900,
                'wizard_step' => 6,
                'is_draft' => false,
                'status' => 'pending',
            ]
        );

        Ground::firstOrCreate(
            ['turf_id' => $turf1->id, 'slug' => 'court-a-full-box'],
            ['owner_id' => $owner->id, 'name' => 'Court A — Full Box Cricket', 'sport_type' => 'Box Cricket', 'surface_type' => 'Artificial Grass', 'size_label' => '110×65 ft', 'capacity' => 18, 'slot_rate_30min' => 800, 'is_active' => true]
        );
        Ground::firstOrCreate(
            ['turf_id' => $turf1->id, 'slug' => 'court-b-football-5v5'],
            ['owner_id' => $owner->id, 'name' => 'Court B — Football 5v5', 'sport_type' => 'Football 5v5', 'surface_type' => 'Artificial Grass', 'size_label' => '95×55 ft', 'capacity' => 12, 'slot_rate_30min' => 750, 'is_active' => true]
        );
        Ground::firstOrCreate(
            ['turf_id' => $turf2->id, 'slug' => 'bopal-main-turf'],
            ['owner_id' => $owner->id, 'name' => 'Bopal Main Cage', 'sport_type' => 'Box Cricket', 'surface_type' => 'Hybrid Turf', 'size_label' => '100×60 ft', 'capacity' => 16, 'slot_rate_30min' => 700, 'is_active' => true]
        );

        Service::firstOrCreate(
            ['owner_id' => $owner->id, 'slug' => 'box-cricket-full-turf'],
            ['turf_id' => $turf1->id, 'title' => 'Box Cricket - Full Turf', 'duration_minutes' => 60, 'price' => 1600, 'status' => 'published', 'is_featured' => true]
        );
        Service::firstOrCreate(
            ['owner_id' => $owner->id, 'slug' => 'football-7v7-match'],
            ['turf_id' => $turf1->id, 'title' => 'Football 7v7 Match', 'duration_minutes' => 90, 'price' => 3600, 'status' => 'published', 'is_featured' => false]
        );
        Service::firstOrCreate(
            ['owner_id' => $owner->id, 'slug' => 'morning-coaching-drill'],
            ['turf_id' => $turf2->id, 'title' => 'Morning Coaching Session', 'duration_minutes' => 60, 'price' => 900, 'status' => 'draft', 'is_featured' => false]
        );

        $form = CustomForm::firstOrCreate(
            ['owner_id' => $owner->id, 'slug' => 'greenfield-booking-form'],
            [
                'turf_id' => $turf1->id,
                'name' => 'GreenField Checkout Form',
                'fields' => FormBuilderController::defaultFields(),
                'is_active' => true,
            ]
        );

        if (! $owner->formSubmissions()->exists()) {
            FormSubmission::create([
                'owner_id' => $owner->id,
                'custom_form_id' => $form->id,
                'turf_id' => $turf1->id,
                'submitter_name' => 'Priya Mehta',
                'submitter_email' => 'priya.mehta@example.com',
                'submitter_phone' => '9825011223',
                'payload' => ['Number of Players' => 10, 'Team Name' => 'Thunder Hawks', 'Equipment / Format' => 'Tennis Ball Kit'],
                'status' => 'new',
            ]);
            FormSubmission::create([
                'owner_id' => $owner->id,
                'custom_form_id' => $form->id,
                'turf_id' => $turf1->id,
                'submitter_name' => 'Arjun Desai',
                'submitter_email' => 'arjun@example.com',
                'submitter_phone' => '9879044556',
                'payload' => ['Number of Players' => 14, 'Team Name' => 'Bodakdev XI', 'Equipment / Format' => 'Football + Bibs'],
                'status' => 'reviewed',
                'notes' => 'Assigned 4 spare footballs.',
            ]);
        }

        if (! $owner->staffMembers()->exists()) {
            $ramesh = StaffMember::create([
                'owner_id' => $owner->id,
                'turf_id' => $turf1->id,
                'name' => 'Ramesh Solanki',
                'role_title' => 'Ground Supervisor',
                'email' => 'ramesh@greenfield.test',
                'phone' => '9825133445',
                'shift_label' => 'Morning',
                'shift_start' => '06:00',
                'shift_end' => '14:00',
                'working_days' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
                'is_active' => true,
            ]);

            StaffMember::create([
                'owner_id' => $owner->id,
                'turf_id' => $turf2->id,
                'name' => 'Mahesh Jadeja',
                'role_title' => 'Evening Manager',
                'email' => 'mahesh@greenfield.test',
                'phone' => '9825177889',
                'shift_label' => 'Evening',
                'shift_start' => '15:00',
                'shift_end' => '24:00',
                'working_days' => ['Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                'is_active' => true,
            ]);

            StaffAttendance::create([
                'owner_id' => $owner->id,
                'staff_member_id' => $ramesh->id,
                'attendance_date' => now()->toDateString(),
                'status' => 'present',
                'check_in_time' => '05:55',
            ]);
        }

        Coupon::firstOrCreate(
            ['owner_id' => $owner->id, 'code' => 'TURF10'],
            ['title' => 'Flat 10% Off Early Bird', 'discount_type' => 'percent', 'discount_value' => 10, 'min_order_amount' => 1200, 'usage_limit' => 200, 'used_count' => 12, 'expires_at' => now()->addMonths(3), 'is_active' => true]
        );
        Coupon::firstOrCreate(
            ['owner_id' => $owner->id, 'code' => 'FLAT200'],
            ['title' => 'Weekend Match Discount', 'discount_type' => 'flat', 'discount_value' => 200, 'min_order_amount' => 1600, 'usage_limit' => 100, 'used_count' => 5, 'expires_at' => now()->addMonths(2), 'is_active' => true]
        );
    }

    protected function seedProWorkspace(Owner $proOwner, User $proUser): void
    {
        $turf = Turf::firstOrCreate(
            ['slug' => 'apex-7v7-andheri-west'],
            [
                'owner_id' => $proOwner->id,
                'name' => 'Apex 7v7 Football Arena',
                'tagline' => 'Floodlit 7v7 Football & Corporate League Ground',
                'address' => 'Plot 18, Andheri West',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'pincode' => '400053',
                'ground_type' => 'Artificial Grass',
                'capacity' => 22,
                'sports' => ['Football 7v7', 'Football 5v5'],
                'amenities' => ['Floodlights', 'Changing Room', 'Cafeteria', 'Parking'],
                'open_247' => true,
                'weekly_hours' => Turf::defaultWeeklyHours(),
                'base_rate_30min' => 1100,
                'peak_rate_30min' => 1600,
                'weekend_rate_30min' => 1400,
                'wizard_step' => 6,
                'is_draft' => false,
                'status' => 'approved',
                'banner_title' => 'Apex 7v7 Midnight Football Hub',
                'banner_subtitle' => '24×7 corporate leagues & matchday turf arena in Andheri West.',
                'banner_image' => 'images/turf-football-club.jpg',
                'primary_color' => '#1D4ED8',
                'secondary_color' => '#0B132B',
                'gallery_images' => [
                    'images/turf-football-club.jpg',
                    'images/turf-hero-pitch.jpg',
                    'images/turf-cricket-arena.jpg',
                ],
                'contact_email' => 'apex@turfsaas.test',
                'contact_phone' => '+91 90000 00004',
                'social_links' => [
                    'instagram' => 'https://instagram.com/apex7v7arena',
                    'youtube' => 'https://youtube.com/@apex7v7arena',
                    'whatsapp' => '919000000004',
                ],
            ]
        );

        if (blank($turf->banner_title)) {
            $turf->update([
                'banner_title' => 'Apex 7v7 Midnight Football Hub',
                'banner_subtitle' => '24×7 corporate leagues & matchday turf arena in Andheri West.',
                'banner_image' => $turf->banner_image ?: 'images/turf-football-club.jpg',
                'primary_color' => '#1D4ED8',
                'secondary_color' => '#0B132B',
                'gallery_images' => $turf->gallery_images ?: [
                    'images/turf-football-club.jpg',
                    'images/turf-hero-pitch.jpg',
                    'images/turf-cricket-arena.jpg',
                ],
                'contact_email' => $turf->contact_email ?: 'apex@turfsaas.test',
                'contact_phone' => $turf->contact_phone ?: '+91 90000 00004',
                'social_links' => $turf->social_links ?: [
                    'instagram' => 'https://instagram.com/apex7v7arena',
                    'youtube' => 'https://youtube.com/@apex7v7arena',
                    'whatsapp' => '919000000004',
                ],
            ]);
        }

        Ground::firstOrCreate(
            ['turf_id' => $turf->id, 'slug' => 'apex-fifa-pitch'],
            ['owner_id' => $proOwner->id, 'name' => 'Apex 7v7 FIFA Pitch', 'sport_type' => 'Football 7v7', 'surface_type' => 'Artificial Grass', 'size_label' => '150×90 ft', 'capacity' => 22, 'slot_rate_30min' => 1100, 'is_active' => true]
        );

        Service::firstOrCreate(
            ['owner_id' => $proOwner->id, 'slug' => 'corporate-7v7-league-slot'],
            ['turf_id' => $turf->id, 'title' => 'Corporate 7v7 League Slot', 'duration_minutes' => 90, 'price' => 4200, 'status' => 'published', 'is_featured' => true]
        );

        if (! $proOwner->leads()->exists()) {
            $l1 = Lead::create([
                'owner_id' => $proOwner->id,
                'turf_id' => $turf->id,
                'name' => 'TCS Mumbai Strikers',
                'phone' => '9820011223',
                'email' => 'sports@tcsmumbai.test',
                'sport_interest' => 'Corporate Tournament',
                'source' => 'Referral',
                'stage' => 'interested',
                'estimated_value' => 28000,
                'follow_up_date' => now()->addDays(2),
                'notes' => 'Looking for 8 Friday evening slots.',
            ]);

            LeadNote::create([
                'owner_id' => $proOwner->id,
                'lead_id' => $l1->id,
                'user_id' => $proUser->id,
                'note' => 'Shared corporate weekend quotation at ₹1,400/slot.',
            ]);

            Lead::create([
                'owner_id' => $proOwner->id,
                'turf_id' => $turf->id,
                'name' => 'Harshil Shah',
                'phone' => '9825044112',
                'sport_interest' => 'Football 7v7',
                'source' => 'Website',
                'stage' => 'new',
                'estimated_value' => 4500,
            ]);

            Lead::create([
                'owner_id' => $proOwner->id,
                'turf_id' => $turf->id,
                'name' => 'Infotech Titans FC',
                'phone' => '9820099887',
                'sport_interest' => 'Football 7v7',
                'source' => 'Phone',
                'stage' => 'converted',
                'estimated_value' => 16500,
                'notes' => 'Confirmed monthly Sunday morning league package.',
            ]);
        }

        OwnerCommunicationSetting::firstOrCreate(
            ['owner_id' => $proOwner->id],
            [
                'email_provider' => 'Gmail SMTP',
                'smtp_host' => 'smtp.gmail.com',
                'smtp_port' => 587,
                'smtp_encryption' => 'tls',
                'from_name' => $proOwner->business_name,
                'from_email' => $proOwner->email,
                'email_enabled' => true,
                'whatsapp_phone_number_id' => '104928172635490',
                'whatsapp_waba_id' => '229384756102938',
                'whatsapp_verify_token' => 'turfsaas_wa_verify_2026',
                'whatsapp_enabled' => true,
            ]
        );

        if (! $proOwner->communicationLogs()->exists()) {
            CommunicationLog::create([
                'owner_id' => $proOwner->id,
                'channel' => 'whatsapp',
                'recipient' => '9820011223',
                'template_name' => 'booking_confirmed_v2',
                'subject' => 'WhatsApp Corporate Quote Follow-up',
                'status' => 'delivered',
                'sent_at' => now()->subHours(2),
            ]);
        }
    }
}
