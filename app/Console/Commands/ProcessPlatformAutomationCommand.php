<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\BookingRefund;
use App\Models\Subscription;
use App\Services\Booking\BookingService;
use App\Services\Booking\SlotAvailabilityService;
use App\Services\MailNotificationService;
use Illuminate\Console\Command;

class ProcessPlatformAutomationCommand extends Command
{
    protected $signature = 'app:process-automation';

    protected $description = 'Release expired holds, complete past bookings, expire lapsed subscriptions, retry failed refunds, and dispatch reminders';

    public function handle(
        SlotAvailabilityService $availability,
        MailNotificationService $mails,
        BookingService $bookingService
    ): int {
        // 1. Release expired booking payment holds
        $releasedHolds = $availability->releaseExpiredHolds();

        // 2. Mark confirmed bookings past ends_at as completed
        $completedBookings = Booking::query()
            ->where('status', 'confirmed')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->update(['status' => 'completed']);

        // 3. Expire active/trialing subscriptions past ends_at
        $expiredSubs = Subscription::query()
            ->whereIn('status', ['active', 'trialing'])
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->update(['status' => 'expired']);

        // 4. Send subscription expiry/renewal reminder emails (within next 3 days)
        $subReminders = 0;
        Subscription::with(['owner.user', 'plan'])
            ->whereIn('status', ['active', 'trialing'])
            ->whereNull('expiry_reminder_sent_at')
            ->whereNotNull('ends_at')
            ->whereBetween('ends_at', [now(), now()->addDays(3)])
            ->get()
            ->each(function (Subscription $sub) use (&$subReminders, $mails): void {
                if (! $sub->owner) {
                    return;
                }

                $sent = $mails->deliverSubscriptionEmailNow(
                    $sub->owner,
                    $sub,
                    null,
                    'expiring_soon'
                );
                if ($sent) {
                    $sub->update(['expiry_reminder_sent_at' => now()]);
                    $subReminders++;
                }
            });

        // 5. Send upcoming match reminders (within next 2 hours)
        $bookingReminders = 0;
        Booking::with(['turf', 'ground', 'user', 'owner'])
            ->where('status', 'confirmed')
            ->whereNull('reminder_sent_at')
            ->whereNotNull('starts_at')
            ->whereBetween('starts_at', [now(), now()->addHours(2)])
            ->get()
            ->each(function (Booking $booking) use (&$bookingReminders, $mails): void {
                $sent = $mails->deliverBookingEmailNow($booking, 'match_reminder');
                if ($sent) {
                    $booking->update(['reminder_sent_at' => now()]);
                    $bookingReminders++;
                }
            });

        // 6. Automatically retry failed Razorpay refunds (up to 3 retries)
        $retriedRefunds = 0;
        BookingRefund::where('status', 'failed')
            ->whereNotNull('gateway_payment_id')
            ->get()
            ->each(function (BookingRefund $refund) use ($bookingService, &$retriedRefunds): void {
                $attempts = (int) data_get($refund->meta, 'retry_count', 0);
                if ($attempts < 3) {
                    $bookingService->retryBookingRefund($refund);
                    $retriedRefunds++;
                }
            });

        $this->info("Automation run: holds={$releasedHolds}, completed_bookings={$completedBookings}, expired_subs={$expiredSubs}, sub_reminders={$subReminders}, booking_reminders={$bookingReminders}, retried_refunds={$retriedRefunds}");

        return self::SUCCESS;
    }
}
