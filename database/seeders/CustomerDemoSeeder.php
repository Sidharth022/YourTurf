<?php

namespace Database\Seeders;

use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\Turf;
use App\Models\TurfReview;
use App\Models\User;
use Illuminate\Database\Seeder;

class CustomerDemoSeeder extends Seeder
{
    public function run(): void
    {
        $customer = User::where('email', 'customer@turfsaas.test')->first();
        if (! $customer) {
            return;
        }

        $customer->update([
            'preferred_city' => 'Ahmedabad',
            'preferred_sport' => 'Box Cricket',
            'bio' => 'Weekend box cricket captain and 7v7 turf player in Ahmedabad.',
        ]);

        $greenfield = Turf::where('slug', 'greenfield-sindhu-bhavan')->first();
        $apex = Turf::where('slug', 'apex-7v7-andheri-west')->first();

        if ($greenfield && $apex) {
            $customer->favouriteTurfs()->syncWithoutDetaching([$greenfield->id, $apex->id]);
        }

        if ($greenfield && ! $customer->reviews()->where('turf_id', $greenfield->id)->exists()) {
            TurfReview::create([
                'user_id' => $customer->id,
                'turf_id' => $greenfield->id,
                'owner_id' => $greenfield->owner_id,
                'rating' => 5,
                'title' => 'Crisp LED Floodlights & Fast Bounce Pitch',
                'comment' => 'Played two weekend box cricket matches on Court A. Turf surface is spotless and drinking water/parking were super smooth.',
                'match_date' => now()->subDays(6),
                'status' => 'published',
            ]);
        }

        if ($apex && ! $customer->reviews()->where('turf_id', $apex->id)->exists()) {
            TurfReview::create([
                'user_id' => $customer->id,
                'turf_id' => $apex->id,
                'owner_id' => $apex->owner_id,
                'rating' => 5,
                'title' => 'Top-tier 7v7 Football Grass in Andheri',
                'comment' => 'Great shock-absorbent 50mm grass with spacious team dugout and clean changing rooms.',
                'match_date' => now()->subDays(12),
                'status' => 'published',
            ]);
        }

        if (! $customer->supportTickets()->exists()) {
            $t1 = SupportTicket::create([
                'ticket_number' => 'TKT-2026-4092',
                'user_id' => $customer->id,
                'turf_id' => $greenfield?->id,
                'owner_id' => $greenfield?->owner_id,
                'subject' => 'Group Tournament Enquiry for Sindhu Bhavan Turf',
                'category' => 'Venue Feedback',
                'priority' => 'normal',
                'status' => 'in_progress',
                'last_reply_at' => now()->subHours(4),
            ]);

            SupportMessage::create([
                'support_ticket_id' => $t1->id,
                'user_id' => $customer->id,
                'sender_role' => 'customer',
                'message' => 'Hi team, do you offer consecutive 3-hour floodlit packages for corporate knockout matches?',
            ]);

            SupportMessage::create([
                'support_ticket_id' => $t1->id,
                'user_id' => null,
                'sender_role' => 'support',
                'message' => 'Hello Priya! Yes, GreenField Sports Arena provides bulk 30-min slot blocks on Court A. Our Booking Engine release will support direct 1-click multi-slot checkout shortly.',
            ]);

            $t2 = SupportTicket::create([
                'ticket_number' => 'TKT-2026-4071',
                'user_id' => $customer->id,
                'turf_id' => $apex?->id,
                'owner_id' => $apex?->owner_id,
                'subject' => 'Parking Availability Before 07:00 Morning Slots',
                'category' => 'Other',
                'priority' => 'low',
                'status' => 'open',
                'last_reply_at' => now()->subDays(1),
            ]);

            SupportMessage::create([
                'support_ticket_id' => $t2->id,
                'user_id' => $customer->id,
                'sender_role' => 'customer',
                'message' => 'Can two-wheelers park inside the gate for 06:00 AM morning sessions?',
            ]);
        }
    }
}
