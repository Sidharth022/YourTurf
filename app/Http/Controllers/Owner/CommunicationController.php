<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\UpdateSmtpSettingsRequest;
use App\Http\Requests\Owner\UpdateWhatsappSettingsRequest;
use App\Models\CommunicationLog;
use App\Models\CommunicationTemplate;
use App\Models\Owner;
use App\Models\OwnerCommunicationSetting;
use App\Services\MailNotificationService;
use App\Services\WhatsappService;
use App\Traits\HandlesOwnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class CommunicationController extends Controller
{
    use HandlesOwnerContext;

    public function index(): View
    {
        $owner = $this->owner();
        $commSetting = $this->resolveSetting($owner);
        $this->ensureDefaultTemplates($owner);

        $emailTemplates = $owner->communicationTemplates()->where('channel', 'email')->orderBy('id')->get();
        $whatsappTemplates = $owner->communicationTemplates()->where('channel', 'whatsapp')->orderBy('id')->get();
        $emailLogs = $owner->communicationLogs()->where('channel', 'email')->latest('id')->take(10)->get();
        $whatsappLogs = $owner->communicationLogs()->where('channel', 'whatsapp')->latest('id')->take(10)->get();
        $whatsappAllowed = plan_allows('whatsapp_enabled', $owner);

        return view('owner.communications.index', compact(
            'owner',
            'commSetting',
            'emailTemplates',
            'whatsappTemplates',
            'emailLogs',
            'whatsappLogs',
            'whatsappAllowed'
        ));
    }

    public function updateSmtp(UpdateSmtpSettingsRequest $request): RedirectResponse
    {
        $owner = $this->owner();
        $setting = $this->resolveSetting($owner);
        $validated = $request->validated();

        $data = [
            'email_provider' => $validated['email_provider'],
            'smtp_host' => $validated['smtp_host'],
            'smtp_port' => $validated['smtp_port'],
            'smtp_encryption' => $validated['smtp_encryption'],
            'smtp_username' => $validated['smtp_username'] ?? null,
            'from_name' => $validated['from_name'] ?? $owner->business_name,
            'from_email' => $validated['from_email'] ?? $owner->email,
            'email_enabled' => $request->boolean('email_enabled', true),
        ];

        if (! empty($validated['smtp_password'])) {
            $data['smtp_password'] = $validated['smtp_password'];
        }

        $setting->update($data);
        activity_log('communications.smtp_updated', 'Updated SMTP email settings', $setting);

        return redirect()->route('owner.communications.index')->with('success', 'SMTP email configuration saved.');
    }

    public function sendTestEmail(Request $request, MailNotificationService $mails): RedirectResponse
    {
        $owner = $this->owner();
        $recipient = $request->input('test_email') ?: ($owner->email ?: $owner->user->email);

        $request->merge(['recipient_email' => $recipient])->validate([
            'recipient_email' => ['required', 'email'],
        ]);

        $status = 'sent';
        $subject = 'Test Email from ' . $owner->business_name;
        $ownerSetting = $this->resolveSetting($owner);
        $errorMsg = null;

        try {
            $body = "Hello from {$owner->business_name} on " . setting('site_name', 'YourTurf') . '! Your SMTP email delivery is active.';

            if ($mails->hasConfiguredOwnerSmtp($ownerSetting) && method_exists(Mail::getFacadeRoot(), 'build')) {
                $mailer = Mail::build([
                    'transport' => 'smtp',
                    'host' => $ownerSetting->smtp_host,
                    'port' => (int) ($ownerSetting->smtp_port ?: 587),
                    'encryption' => $ownerSetting->smtp_encryption === 'none' ? null : ($ownerSetting->smtp_encryption ?: 'tls'),
                    'username' => $ownerSetting->smtp_username,
                    'password' => $ownerSetting->smtp_password,
                ]);
                $mailer->raw($body, function ($message) use ($recipient, $subject, $ownerSetting) {
                    $message->to($recipient)->subject($subject);
                    if (! empty($ownerSetting->from_email)) {
                        $message->from($ownerSetting->from_email, $ownerSetting->from_name ?: config('app.name'));
                    }
                });
            } else {
                Mail::raw($body, function ($message) use ($recipient, $subject) {
                    $message->to($recipient)->subject($subject);
                });
            }
        } catch (\Throwable $e) {
            $status = 'failed';
            $errorMsg = $e->getMessage();
            Log::warning('Owner test email failed', ['owner_id' => $owner->id, 'error' => $errorMsg]);
        }

        CommunicationLog::create([
            'owner_id' => $owner->id,
            'channel' => 'email',
            'recipient' => $recipient,
            'template_name' => 'SMTP Test Notification',
            'subject' => $subject,
            'status' => $status,
            'sent_at' => now(),
        ]);

        activity_log('communications.test_email', "Sent test email to {$recipient} ({$status})");

        if ($status === 'failed') {
            return redirect()->route('owner.communications.index')
                ->with('error', "Test email to {$recipient} failed via SMTP: " . ($errorMsg ?: 'Check credentials.'));
        }

        return redirect()->route('owner.communications.index')
            ->with('success', "Test email sent to {$recipient}.");
    }

    public function updateTemplate(Request $request, CommunicationTemplate $template): RedirectResponse
    {
        $this->authorizeOwnerRecord($template);

        $validated = $request->validate([
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:3000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $template->update([
            'subject' => $validated['subject'] ?? $template->subject,
            'body' => $validated['body'],
            'is_active' => $request->boolean('is_active'),
        ]);

        activity_log('communications.template_updated', "Updated {$template->channel} template {$template->name}", $template);

        return redirect()->route('owner.communications.index')
            ->with('success', "Template '{$template->name}' updated.");
    }

    public function updateWhatsapp(UpdateWhatsappSettingsRequest $request): RedirectResponse
    {
        $owner = $this->owner();
        abort_unless(plan_allows('whatsapp_enabled', $owner), 403, 'Pro Scale plan required for WhatsApp Cloud API.');

        $setting = $this->resolveSetting($owner);
        $validated = $request->validated();

        $data = [
            'whatsapp_phone_number_id' => $validated['whatsapp_phone_number_id'],
            'whatsapp_waba_id' => $validated['whatsapp_waba_id'],
            'whatsapp_verify_token' => $validated['whatsapp_verify_token'] ?? 'turfsaas_wa_verify',
            'whatsapp_enabled' => $request->boolean('whatsapp_enabled', true),
        ];

        if (! empty($validated['whatsapp_access_token'])) {
            $data['whatsapp_access_token'] = $validated['whatsapp_access_token'];
        }

        $setting->update($data);
        activity_log('communications.whatsapp_updated', 'Updated WhatsApp Cloud API credentials', $setting);

        return redirect()->route('owner.communications.index', ['#tabWhatsapp'])
            ->with('success', 'WhatsApp Cloud API credentials saved.');
    }

    public function sendTestWhatsapp(Request $request, WhatsappService $whatsapp): RedirectResponse
    {
        $owner = $this->owner();
        abort_unless(plan_allows('whatsapp_enabled', $owner), 403, 'Pro Scale plan required for WhatsApp Cloud API.');

        $validated = $request->validate([
            'test_phone' => ['nullable', 'string', 'max:25'],
        ]);

        $recipient = trim((string) ($validated['test_phone'] ?? $owner->phone ?? ''));
        if ($recipient === '') {
            return redirect()->route('owner.communications.index', ['#tabWhatsapp'])
                ->with('error', 'Please enter a valid recipient phone number before testing WhatsApp Cloud API.');
        }

        $result = $whatsapp->sendApprovedTemplate(
            $owner,
            $recipient,
            'hello_world',
            [],
            'en_US'
        );

        activity_log('communications.test_whatsapp', "WhatsApp test to {$recipient} ({$result['status']})");

        if (! $result['ok']) {
            return redirect()->route('owner.communications.index', ['#tabWhatsapp'])
                ->with('warning', 'WhatsApp message was not delivered: ' . ($result['error'] ?? 'Check Meta credentials.'));
        }

        return redirect()->route('owner.communications.index', ['#tabWhatsapp'])
            ->with('success', "WhatsApp message sent via Meta Cloud API to {$recipient}.");
    }

    protected function resolveSetting(Owner $owner): OwnerCommunicationSetting
    {
        return OwnerCommunicationSetting::firstOrCreate(
            ['owner_id' => $owner->id],
            [
                'email_provider' => 'Gmail SMTP',
                'smtp_host' => 'smtp.gmail.com',
                'smtp_port' => 587,
                'smtp_encryption' => 'tls',
                'from_name' => $owner->business_name,
                'from_email' => $owner->email,
                'email_enabled' => true,
            ]
        );
    }

    protected function ensureDefaultTemplates(Owner $owner): void
    {
        $defaults = [
            ['channel' => 'email', 'slug' => 'booking-confirmation', 'name' => 'Booking Confirmation', 'subject' => 'Your Turf Slots at {{turf_name}} are Confirmed!', 'body' => 'Hi {{customer_name}}, your slots {{slots}} on {{date}} at {{turf_name}} are confirmed.', 'is_active' => true],
            ['channel' => 'email', 'slug' => 'payment-receipt', 'name' => 'Payment Receipt', 'subject' => 'Payment Receipt for Booking #{{booking_ref}}', 'body' => 'Thank you for paying ₹{{amount}} at {{turf_name}}.', 'is_active' => true],
            ['channel' => 'email', 'slug' => 'cancellation-notice', 'name' => 'Cancellation Notice', 'subject' => 'Booking #{{booking_ref}} Cancelled & Refund Status', 'body' => 'Your booking #{{booking_ref}} has been cancelled per venue policy.', 'is_active' => true],
            ['channel' => 'email', 'slug' => 'slot-reminder', 'name' => 'Slot Reminder (2h Prior)', 'subject' => 'Reminder: Your match starts in 2 hours!', 'body' => 'Your match at {{turf_name}} starts at {{start_time}}. Arrive 15 minutes early.', 'is_active' => false],
            ['channel' => 'whatsapp', 'slug' => 'booking_confirmed_v2', 'name' => 'booking_confirmed_v2', 'subject' => null, 'body' => 'Hi {{1}}, your turf booking at {{2}} is confirmed for {{3}} ({{4}}).', 'is_active' => true],
            ['channel' => 'whatsapp', 'slug' => 'slot_reminder_2hr', 'name' => 'slot_reminder_2hr', 'subject' => null, 'body' => 'Reminder: Match at {{1}} begins in 2 hours! Show code {{2}} at reception.', 'is_active' => true],
        ];

        foreach ($defaults as $tpl) {
            CommunicationTemplate::firstOrCreate(
                [
                    'owner_id' => $owner->id,
                    'channel' => $tpl['channel'],
                    'slug' => $tpl['slug'],
                ],
                $tpl + ['owner_id' => $owner->id]
            );
        }
    }
}
