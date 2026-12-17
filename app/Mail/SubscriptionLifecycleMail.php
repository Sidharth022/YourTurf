<?php

namespace App\Mail;

use App\Models\Owner;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SubscriptionLifecycleMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Owner $owner,
        public Subscription $subscription,
        public ?SubscriptionPayment $payment = null,
        public string $eventType = 'activated'
    ) {}

    public function envelope(): Envelope
    {
        $siteName = (string) setting('site_name', config('app.name', 'YourTurf'));
        $planName = $this->subscription->plan?->name ?? 'Turf Owner Plan';
        $invoice = $this->payment?->invoice_number;

        $subject = match ($this->eventType) {
            'renewed' => 'Auto-Renewal Receipt' . ($invoice ? " ({$invoice})" : '') . " - {$planName} | {$siteName}",
            'upgraded' => "Plan Switched to {$planName}" . ($invoice ? " ({$invoice})" : '') . " | {$siteName}",
            'payment_failed' => "Action Required: {$planName} Auto-Renewal Payment Failed | {$siteName}",
            'expiring_soon' => "Reminder: Your {$planName} Subscription Renews / Expires Soon | {$siteName}",
            'autorenew_cancelled' => "Auto-Renewal Cancelled: {$planName} | {$siteName}",
            default => "Subscription Activated: {$planName} | {$siteName}",
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.subscription-lifecycle',
        );
    }
}
