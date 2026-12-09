<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification OTP</title>
</head>
<body style="margin:0;padding:0;background-color:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#111827;">
    <table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:540px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e5e7eb;">
                    <tr>
                        <td style="background:#0F7B56;padding:24px 28px;color:#ffffff;">
                            <div style="font-size:20px;font-weight:700;">{{ setting('site_name', config('app.name', 'YourTurf')) }}</div>
                            <div style="font-size:13px;opacity:0.9;margin-top:4px;">Account Email Verification</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 14px;font-size:15px;">Hi <strong>{{ $user->name }}</strong>,</p>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#4b5563;">
                                Thank you for registering as a <strong>{{ $user->isOwner() ? 'Turf Owner' : 'Customer' }}</strong>. Enter the 6-digit verification code below to verify your email address:
                            </p>

                            <div style="text-align:center;margin:24px 0;">
                                <div style="display:inline-block;padding:14px 28px;background:#ecfdf5;border:2px dashed #0F7B56;border-radius:10px;font-size:32px;font-weight:700;letter-spacing:8px;color:#065f46;">
                                    {{ $otp }}
                                </div>
                            </div>

                            <p style="margin:0 0 12px;font-size:13px;color:#6b7280;text-align:center;">
                                This OTP is valid for <strong>{{ $expiresInMinutes }} minutes</strong>. Never share this code with anyone.
                            </p>
                            <p style="margin:20px 0 0;font-size:12px;color:#9ca3af;border-top:1px solid #f3f4f6;padding-top:14px;">
                                If you did not create an account on {{ setting('site_name', 'YourTurf') }}, you can safely ignore this email.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
