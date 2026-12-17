<?php

namespace App\Services;

use App\Jobs\SendBookingWhatsappJob;
use App\Jobs\SendTransactionalMailJob;
use App\Mail\BookingLifecycleMail;
use App\Mail\SubscriptionLifecycleMail;
use App\Models\Booking;
use App\Models\CommunicationLog;
use App\Models\CommunicationTemplate;
use App\Models\Owner;
use App\Models\OwnerCommunicationSetting;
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
        try {
            SendTransactionalMailJob::dispatch('subscription', $subscription->id, $eventType, $payment?->id);

            return true;
        } catch (Throwable $e) {
            Log::warning('Failed queueing subscription lifecycle email', [
                'subscription_id' => $subscription->id,
                'message' => $e->getMessage(),
            ]);

            return $this->deliverSubscriptionEmailNow($owner, $subscription, $payment, $eventType);
        }
    }

    public function sendBookingLifecycle(Booking $booking, string $eventType = 'confirmed'): bool
    {
        try {
            SendTransactionalMailJob::dispatch('booking', $booking->id, $eventType);

            if ($booking->owner_id && in_array($eventType, ['confirmed', 'cancelled'], true)) {
                SendBookingWhatsappJob::dispatch($booking->id, $eventType);
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('Failed queueing booking lifecycle email', [
                'booking_id' => $booking->id,
                'message' => $e->getMessage(),
            ]);

            return $this->deliverBookingEmailNow($booking, $eventType);
        }
    }

    public function deliverSubscriptionEmailNow(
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

    public function deliverBookingEmailNow(Booking $booking, string $eventType = 'confirmed'): bool
    {
        $booking->loadMissing(['turf', 'ground', 'user', 'owner']);

        $recipient = trim((string) ($booking->customer_email ?: $booking->user?->email));
        if ($recipient === '' || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $ownerSetting = $booking->owner_id
            ? OwnerCommunicationSetting::where('owner_id', $booking->owner_id)->first()
            : null;

        $templateSlug = match ($eventType) {
            'cancelled' => 'cancellation-notice',
            default => 'booking-confirmation',
        };

        $customTemplate = $booking->owner_id
            ? CommunicationTemplate::where('owner_id', $booking->owner_id)
                ->where('channel', 'email')
                ->where('slug', $templateSlug)
                ->where('is_active', true)
                ->first()
            : null;

        $subject = "Booking {$booking->booking_reference} (" . ($booking->turf?->name ?? 'Turf') . ')';
        $status = 'sent';

        try {
            $mailable = new BookingLifecycleMail($booking, $eventType);

            if ($customTemplate && ! empty($customTemplate->subject)) {
                $subject = $this->renderTemplateString($customTemplate->subject, $booking);
            }

            if ($this->hasConfiguredOwnerSmtp($ownerSetting) && method_exists(Mail::getFacadeRoot(), 'build')) {
                $mailer = Mail::build([
                    'transport' => 'smtp',
                    'host' => $ownerSetting->smtp_host,
                    'port' => (int) ($ownerSetting->smtp_port ?: 587),
                    'encryption' => $ownerSetting->smtp_encryption === 'none' ? null : ($ownerSetting->smtp_encryption ?: 'tls'),
                    'username' => $ownerSetting->smtp_username,
                    'password' => $ownerSetting->smtp_password,
                ]);

                if ($customTemplate && ! empty($customTemplate->body) && ! app()->runningUnitTests()) {
                    $renderedBody = $this->renderTemplateString($customTemplate->body, $booking);
                    $mailer->raw($renderedBody, function ($msg) use ($recipient, $subject, $ownerSetting) {
                        $msg->to($recipient)->subject($subject);
                        if (! empty($ownerSetting->from_email)) {
                            $msg->from($ownerSetting->from_email, $ownerSetting->from_name ?: config('app.name'));
                        }
                    });
                } else {
                    $mailer->to($recipient)->send($mailable);
                }
            } else {
                Mail::to($recipient)->send($mailable);
            }
        } catch (Throwable $e) {
            $status = 'failed';
            Log::warning('Failed sending booking lifecycle email', [
                'booking_id' => $booking->id,
                'booking_reference' => $booking->booking_reference,
                'event_type' => $eventType,
                'email' => $recipient,
                'message' => $e->getMessage(),
            ]);
        }

        if ($booking->owner_id) {
            CommunicationLog::create([
                'owner_id' => $booking->owner_id,
                'channel' => 'email',
                'recipient' => $recipient,
                'template_name' => $customTemplate?->name ?? match ($eventType) {
                    'cancelled' => 'Cancellation Notice',
                    'pending' => 'Booking Received',
                    default => 'Booking Confirmation',
                },
                'subject' => $subject,
                'status' => $status,
                'sent_at' => now(),
            ]);
        }

        return $status === 'sent';
    }

    public function hasConfiguredOwnerSmtp(?OwnerCommunicationSetting $setting): bool
    {
        return $setting !== null
            && $setting->email_enabled
            && ! empty($setting->smtp_host)
            && ! empty($setting->smtp_username)
            && ! empty($setting->smtp_password);
    }

    protected function renderTemplateString(string $template, Booking $booking): string
    {
        $replacements = [
            '{{customer_name}}' => (string) $booking->customer_name,
            '{{turf_name}}' => (string) ($booking->turf?->name ?? 'Sports Turf'),
            '{{booking_ref}}' => (string) $booking->booking_reference,
            '{{date}}' => (string) ($booking->booking_date?->format('d M Y') ?? ''),
            '{{slots}}' => $booking->timeWindowLabel(),
            '{{amount}}' => number_format((float) $booking->total_amount, 2),
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }
}
