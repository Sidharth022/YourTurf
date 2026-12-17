<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CommunicationLog;
use App\Models\Owner;
use App\Models\OwnerCommunicationSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsappService
{
    /**
     * Send a Meta-approved WhatsApp Business Cloud API template message (valid outside 24h windows).
     *
     * @param  array<int, string>  $bodyParameters
     * @return array{ok: bool, status: string, message_id: ?string, error: ?string}
     */
    public function sendApprovedTemplate(
        Owner $owner,
        string $rawPhone,
        string $templateName,
        array $bodyParameters = [],
        string $languageCode = 'en'
    ): array {
        $recipient = $this->normalizePhone($rawPhone);

        if (! plan_allows('whatsapp_enabled', $owner)) {
            return $this->recordFailure($owner, $recipient, $templateName, 'Pro Scale plan required for WhatsApp Cloud API.');
        }

        $setting = OwnerCommunicationSetting::where('owner_id', $owner->id)->first();
        if (! $setting || ! $setting->whatsapp_enabled || empty($setting->whatsapp_phone_number_id) || empty($setting->whatsapp_access_token)) {
            return $this->recordFailure(
                $owner,
                $recipient,
                $templateName,
                'WhatsApp Business Phone Number ID and Access Token are required in Communications Settings.'
            );
        }

        if ($recipient === '') {
            return $this->recordFailure($owner, $rawPhone, $templateName, 'Valid recipient phone number is required.');
        }

        try {
            $endpoint = sprintf(
                'https://graph.facebook.com/v20.0/%s/messages',
                urlencode((string) $setting->whatsapp_phone_number_id)
            );

            $templatePayload = [
                'name' => $templateName,
                'language' => ['code' => $languageCode],
            ];

            if (! empty($bodyParameters)) {
                $templatePayload['components'] = [[
                    'type' => 'body',
                    'parameters' => array_map(
                        fn ($val) => ['type' => 'text', 'text' => (string) $val],
                        array_values($bodyParameters)
                    ),
                ]];
            }

            $response = Http::withToken((string) $setting->whatsapp_access_token)
                ->timeout(12)
                ->post($endpoint, [
                    'messaging_product' => 'whatsapp',
                    'recipient_type' => 'individual',
                    'to' => $recipient,
                    'type' => 'template',
                    'template' => $templatePayload,
                ]);

            if ($response->successful()) {
                $messageId = (string) ($response->json('messages.0.id') ?? '');

                CommunicationLog::create([
                    'owner_id' => $owner->id,
                    'channel' => 'whatsapp',
                    'recipient' => $recipient,
                    'template_name' => $templateName,
                    'subject' => $messageId ? "WhatsApp Template Sent (ID: {$messageId})" : "WhatsApp Template ({$templateName})",
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);

                return [
                    'ok' => true,
                    'status' => 'sent',
                    'message_id' => $messageId ?: null,
                    'error' => null,
                ];
            }

            $errorMsg = (string) ($response->json('error.message') ?: ('Meta Graph API HTTP ' . $response->status()));
            Log::warning('WhatsApp Cloud API rejected template message', [
                'owner_id' => $owner->id,
                'template' => $templateName,
                'status' => $response->status(),
                'error' => $errorMsg,
            ]);

            return $this->recordFailure($owner, $recipient, $templateName, $errorMsg);
        } catch (Throwable $e) {
            Log::warning('WhatsApp Cloud API exception', [
                'owner_id' => $owner->id,
                'message' => $e->getMessage(),
            ]);

            return $this->recordFailure($owner, $recipient, $templateName, $e->getMessage());
        }
    }

    public function sendBookingUpdate(Booking $booking, string $eventType = 'confirmed'): array
    {
        $booking->loadMissing(['owner', 'turf']);
        $owner = $booking->owner;
        if (! $owner || empty($booking->customer_phone)) {
            return ['ok' => false, 'status' => 'failed', 'message_id' => null, 'error' => 'Missing owner or customer phone.'];
        }

        $setting = OwnerCommunicationSetting::where('owner_id', $owner->id)->first();
        if (! $setting || ! $setting->whatsapp_enabled || ! plan_allows('whatsapp_enabled', $owner)) {
            return ['ok' => false, 'status' => 'skipped', 'message_id' => null, 'error' => 'WhatsApp automation not enabled.'];
        }

        $turfName = $booking->turf?->name ?? 'Sports Turf';
        if ($eventType === 'cancelled') {
            return $this->sendApprovedTemplate(
                $owner,
                (string) $booking->customer_phone,
                'booking_cancelled',
                [
                    $booking->customer_name,
                    $booking->booking_reference,
                    $turfName,
                ]
            );
        }

        return $this->sendApprovedTemplate(
            $owner,
            (string) $booking->customer_phone,
            'booking_confirmed',
            [
                $booking->customer_name,
                $booking->booking_reference,
                $turfName,
                ($booking->booking_date?->format('d M Y') ?? '') . ' (' . $booking->timeWindowLabel() . ')',
            ]
        );
    }

    protected function recordFailure(Owner $owner, string $recipient, string $templateName, string $reason): array
    {
        CommunicationLog::create([
            'owner_id' => $owner->id,
            'channel' => 'whatsapp',
            'recipient' => $recipient ?: 'unknown',
            'template_name' => $templateName,
            'subject' => 'Failed: ' . mb_substr($reason, 0, 180),
            'status' => 'failed',
            'sent_at' => now(),
        ]);

        return [
            'ok' => false,
            'status' => 'failed',
            'message_id' => null,
            'error' => $reason,
        ];
    }

    protected function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?: '';
        if (strlen($digits) === 10) {
            return '91' . $digits;
        }

        return $digits;
    }
}
