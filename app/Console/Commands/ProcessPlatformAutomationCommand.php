<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\BookingRefund;
use App\Services\Booking\BookingService;
use App\Services\Booking\SlotAvailabilityService;
use App\Services\MailNotificationService;
use App\Services\WalletService;
use Illuminate\Console\Command;

class ProcessPlatformAutomationCommand extends Command
{
    protected $signature = 'app:process-automation';

    protected $description = 'Release expired holds, complete past bookings, retry failed refunds, release T+2 wallet funds, and dispatch reminders';

    public function handle(
        SlotAvailabilityService $availability,
        MailNotificationService $mails,
        BookingService $bookingService,
        WalletService $walletService
    ): int {
        // 1. Release expired booking payment holds
        $releasedHolds = $availability->releaseExpiredHolds();

        // 2. Mark confirmed bookings past ends_at as completed
        $completedBookings = Booking::query()
            ->where('status', 'confirmed')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->update(['status' => 'completed']);

        // 3. Send upcoming match reminders (within next 2 hours)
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

        // 7. Release matured Owner Wallet credits (24h post-match + T+2 settlement)
        $walletReleases = $walletService->releaseMaturedCredits();

        $this->info("Automation run: holds={$releasedHolds}, completed_bookings={$completedBookings}, booking_reminders={$bookingReminders}, retried_refunds={$retriedRefunds}, wallet_releases={$walletReleases}");

        return self::SUCCESS;
    }
}
