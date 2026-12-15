<?php

namespace App\Services;

use App\Mail\BookingLifecycleMail;
use App\Mail\SubscriptionLifecycleMail;
use App\Models\Booking;
use App\Models\Owner;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MailNotificationService
{
    public function sendSubscriptionLifecycle(
        Owner $owner,
        Subscription $subscription,
        ?SubscriptionPayment $payment = null,
        string $eventType = 'activated'
    ): bool {
        $owner->loadMissing('user');
        $subscription->loadMissing('plan');

        $recipient = trim((string) ($owner->user?->email ?: $owner->email));
        if ($recipient === '' || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        try {
            Mail::to($recipient)->send(new SubscriptionLifecycleMail(
                $owner,
                $subscription,
                $payment,
                $eventType
            ));

            return true;
        } catch (Throwable $e) {
            Log::warning('Failed sending subscription lifecycle email', [
                'owner_id' => $owner->id,
                'subscription_id' => $subscription->id,
                'event_type' => $eventType,
                'email' => $recipient,
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function sendBookingLifecycle(Booking $booking, string $eventType = 'confirmed'): bool
    {
        $booking->loadMissing(['turf', 'ground', 'user']);

        $recipient = trim((string) ($booking->customer_email ?: $booking->user?->email));
        if ($recipient === '' || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        try {
            Mail::to($recipient)->send(new BookingLifecycleMail($booking, $eventType));

            return true;
        } catch (Throwable $e) {
            Log::warning('Failed sending booking lifecycle email', [
                'booking_id' => $booking->id,
                'booking_reference' => $booking->booking_reference,
                'event_type' => $eventType,
                'email' => $recipient,
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
