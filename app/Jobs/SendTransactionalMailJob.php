<?php

namespace App\Jobs;

use App\Mail\BookingLifecycleMail;
use App\Mail\SubscriptionLifecycleMail;
use App\Models\Booking;
use App\Models\Owner;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\MailNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendTransactionalMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(
        public string $kind, // 'booking' | 'subscription'
        public int $modelId,
        public string $eventType,
        public ?int $paymentId = null
    ) {}

    public function handle(MailNotificationService $mails): void
    {
        if ($this->kind === 'booking') {
            $booking = Booking::find($this->modelId);
            if ($booking) {
                $mails->deliverBookingEmailNow($booking, $this->eventType);
            }

            return;
        }

        if ($this->kind === 'subscription') {
            $subscription = Subscription::with(['owner.user', 'plan'])->find($this->modelId);
            $payment = $this->paymentId ? SubscriptionPayment::find($this->paymentId) : null;
            if ($subscription && $subscription->owner instanceof Owner) {
                $mails->deliverSubscriptionEmailNow($subscription->owner, $subscription, $payment, $this->eventType);
            }
        }
    }
}
