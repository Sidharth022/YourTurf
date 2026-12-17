<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Notification</title>
</head>
<body style="margin:0;padding:0;background-color:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#111827;">
@php
    $siteName = setting('site_name', config('app.name', 'YourTurf'));
    $turf = $booking->turf;
    $headerColor = match ($eventType) {
        'cancelled' => '#b91c1c',
        'pending' => '#b45309',
        default => '#0F7B56',
    };
    $heading = match ($eventType) {
        'cancelled' => 'Turf Booking Cancelled',
        'pending' => 'Booking Received (Pay at Venue / Verification)',
        'match_reminder' => 'Match Starting Soon — Reminder',
        default => 'Turf Booking Confirmed!',
    };
    $ctaUrl = $booking->user_id
        ? route('customer.bookings.show', $booking)
        : ($turf ? route('turfs.show', $turf->slug) : route('home'));
@endphp
<table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px;">
    <tr>
        <td align="center">
            <table width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e5e7eb;">
                <tr>
                    <td style="background:{{ $headerColor }};padding:24px 28px;color:#ffffff;">
                        <div style="font-size:20px;font-weight:700;">{{ $turf?->name ?? $siteName }}</div>
                        <div style="font-size:13px;opacity:0.92;margin-top:4px;">{{ $heading }}</div>
                    </td>
                </tr>
                <tr>
                    <td style="padding:28px;">
                        <p style="margin:0 0 12px;font-size:15px;">Hi <strong>{{ $booking->customer_name }}</strong>,</p>
                        <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#4b5563;">
                            @if ($eventType === 'cancelled')
                                Your booking <strong>{{ $booking->booking_reference }}</strong> has been cancelled{{ $booking->cancellation_reason ? ': ' . $booking->cancellation_reason : '.' }}
                            @elseif ($eventType === 'match_reminder')
                                Friendly reminder: your turf session <strong>{{ $booking->booking_reference }}</strong> is coming up today! Please arrive 10 minutes early and show your booking reference at reception.
                            @elseif ($eventType === 'pending')
                                Your slots are locked under reference <strong>{{ $booking->booking_reference }}</strong>. Complete remaining payment at the venue reception on arrival.
                            @else
                                Your match slots are confirmed! Present your booking reference <strong>{{ $booking->booking_reference }}</strong> when you arrive at the venue.
                            @endif
                        </p>

                        <table width="100%" cellpadding="0" cellspacing="0" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;margin-bottom:20px;">
                            <tr>
                                <td style="padding:14px 18px;font-size:13px;">
                                    <table width="100%" cellpadding="4" cellspacing="0">
                                        <tr>
                                            <td style="color:#6b7280;">Reference</td>
                                            <td align="right" style="font-weight:700;color:#111827;">{{ $booking->booking_reference }}</td>
                                        </tr>
                                        <tr>
                                            <td style="color:#6b7280;">Venue</td>
                                            <td align="right" style="font-weight:600;">{{ $turf?->name ?? 'Sports Arena' }}{{ $booking->ground ? ' • ' . $booking->ground->name : '' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="color:#6b7280;">Date</td>
                                            <td align="right" style="font-weight:600;">{{ $booking->booking_date?->format('D, d M Y') }}</td>
                                        </tr>
                                        <tr>
                                            <td style="color:#6b7280;">Slot Window</td>
                                            <td align="right" style="font-weight:600;">{{ $booking->timeWindowLabel() }}</td>
                                        </tr>
                                        <tr>
                                            <td style="color:#6b7280;">Total Amount</td>
                                            <td align="right" style="font-weight:700;">₹{{ number_format((float) $booking->total_amount, 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td style="color:#6b7280;">Paid Online</td>
                                            <td align="right" style="font-weight:600;color:#0F7B56;">₹{{ number_format((float) $booking->paid_amount, 2) }}</td>
                                        </tr>
                                        @if ((float) $booking->balance_amount > 0 && $eventType !== 'cancelled')
                                            <tr>
                                                <td style="color:#6b7280;">Balance Due at Turf</td>
                                                <td align="right" style="font-weight:700;color:#b45309;">₹{{ number_format((float) $booking->balance_amount, 2) }}</td>
                                            </tr>
                                        @endif
                                    </table>
                                </td>
                            </tr>
                        </table>

                        <div style="text-align:center;margin:22px 0;">
                            <a href="{{ $ctaUrl }}"
                               style="display:inline-block;padding:12px 24px;background:{{ $headerColor }};color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;border-radius:8px;">
                                View Booking Details
                            </a>
                        </div>

                        <p style="margin:20px 0 0;font-size:12px;color:#9ca3af;border-top:1px solid #f3f4f6;padding-top:14px;">
                            Sent automatically by {{ $siteName }} ({{ setting('company_name', 'SaimanTech') }}).
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
