<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Notification</title>
</head>
<body style="margin:0;padding:0;background-color:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#111827;">
@php
    $siteName = setting('site_name', config('app.name', 'YourTurf'));
    $planName = $subscription->plan?->name ?? 'Turf Owner Plan';
    $ownerName = $owner->user?->name ?? $owner->business_name;

    $heading = match ($eventType) {
        'renewed' => 'Subscription Auto-Renewed Successfully',
        'upgraded' => 'Subscription Plan Updated',
        'payment_failed' => 'Auto-Renewal Payment Needs Attention',
        'expiring_soon' => 'Upcoming Plan Renewal / Expiry Reminder',
        'autorenew_cancelled' => 'Auto-Renewal Turned Off',
        default => 'Your Owner Subscription is Active',
    };

    $leadText = match ($eventType) {
        'renewed' => "Your {$planName} subscription has been automatically renewed via Razorpay and your workspace remains uninterrupted.",
        'upgraded' => "Your workspace has been updated to the {$planName} plan. All included modules and quotas are active now.",
        'payment_failed' => "Razorpay could not complete your scheduled auto-renewal charge for {$planName}. Please update your payment method or renew manually to avoid service interruption.",
        'expiring_soon' => $subscription->auto_renew
            ? "Friendly reminder: your {$planName} plan is scheduled to auto-renew via Razorpay on " . ($subscription->ends_at?->format('d M Y') ?? 'your billing date') . '. Keep your UPI/Card active for uninterrupted turf bookings.'
            : "Reminder: your {$planName} plan expires on " . ($subscription->ends_at?->format('d M Y') ?? 'your expiry date') . '. Renew anytime from your Owner Subscription page to keep your venue online.',
        'autorenew_cancelled' => "Auto-renewal for {$planName} has been cancelled. You will continue to enjoy full access until the end of your current billing period.",
        default => "Welcome aboard! Your {$planName} plan is now active and your Turf Owner portal is ready.",
    };

    $headerColor = in_array($eventType, ['payment_failed', 'expiring_soon'], true) ? '#b45309' : '#0F7B56';
@endphp
<table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px;">
    <tr>
        <td align="center">
            <table width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e5e7eb;">
                <tr>
                    <td style="background:{{ $headerColor }};padding:24px 28px;color:#ffffff;">
                        <div style="font-size:20px;font-weight:700;">{{ $siteName }}</div>
                        <div style="font-size:13px;opacity:0.92;margin-top:4px;">{{ $heading }}</div>
                    </td>
                </tr>
                <tr>
                    <td style="padding:28px;">
                        <p style="margin:0 0 12px;font-size:15px;">Hi <strong>{{ $ownerName }}</strong>,</p>
                        <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#4b5563;">
                            {{ $leadText }}
                        </p>

                        <table width="100%" cellpadding="0" cellspacing="0" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;margin-bottom:20px;">
                            <tr>
                                <td style="padding:14px 18px;font-size:13px;">
                                    <table width="100%" cellpadding="4" cellspacing="0">
                                        <tr>
                                            <td style="color:#6b7280;">Business</td>
                                            <td align="right" style="font-weight:600;color:#111827;">{{ $owner->business_name }}</td>
                                        </tr>
                                        <tr>
                                            <td style="color:#6b7280;">Plan &amp; Cycle</td>
                                            <td align="right" style="font-weight:600;color:#111827;">{{ $planName }} ({{ ucfirst($subscription->billing_cycle) }})</td>
                                        </tr>
                                        <tr>
                                            <td style="color:#6b7280;">Auto-Renewal</td>
                                            <td align="right" style="font-weight:600;color:#0F7B56;">
                                                {{ $subscription->auto_renew ? 'Enabled (Razorpay AutoPay)' : 'Off / Manual Renewal' }}
                                            </td>
                                        </tr>
                                        @if ($payment)
                                            <tr>
                                                <td style="color:#6b7280;">Invoice #</td>
                                                <td align="right" style="font-weight:600;">{{ $payment->invoice_number }}</td>
                                            </tr>
                                            <tr>
                                                <td style="color:#6b7280;">Amount {{ $eventType === 'payment_failed' ? 'Due' : 'Paid' }}</td>
                                                <td align="right" style="font-weight:700;color:#111827;">₹{{ number_format((float) $payment->total_amount, 2) }}</td>
                                            </tr>
                                            @if ($payment->razorpay_payment_id)
                                                <tr>
                                                    <td style="color:#6b7280;">Razorpay Payment ID</td>
                                                    <td align="right" style="font-family:monospace;font-size:12px;">{{ $payment->razorpay_payment_id }}</td>
                                                </tr>
                                            @endif
                                        @endif
                                        @if ($subscription->razorpay_subscription_id)
                                            <tr>
                                                <td style="color:#6b7280;">Razorpay Subscription ID</td>
                                                <td align="right" style="font-family:monospace;font-size:12px;">{{ $subscription->razorpay_subscription_id }}</td>
                                            </tr>
                                        @endif
                                        @if ($subscription->ends_at)
                                            <tr>
                                                <td style="color:#6b7280;">{{ $subscription->auto_renew ? 'Next Renewal Date' : 'Valid Until' }}</td>
                                                <td align="right" style="font-weight:600;">{{ ($subscription->next_billing_at ?? $subscription->ends_at)->format('d M Y') }}</td>
                                            </tr>
                                        @endif
                                    </table>
                                </td>
                            </tr>
                        </table>

                        <div style="text-align:center;margin:22px 0;">
                            <a href="{{ route('owner.subscription.index') }}"
                               style="display:inline-block;padding:12px 24px;background:{{ $headerColor }};color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;border-radius:8px;">
                                Manage Subscription &amp; Invoices
                            </a>
                        </div>

                        <p style="margin:20px 0 0;font-size:12px;color:#9ca3af;border-top:1px solid #f3f4f6;padding-top:14px;">
                            Need billing help? Reply to this email or contact {{ setting('contact_email', 'support@saimantech.in') }}.
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
