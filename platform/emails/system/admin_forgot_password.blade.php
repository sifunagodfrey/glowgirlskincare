<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Glowgirl Skincare Kenya Admin Panel - Password Reset</title>
</head>
<body style="margin:0;padding:0;background-color:#f5e9d6;font-family:Arial,Helvetica,sans-serif;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f5e9d6;padding:30px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color:#ffffff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);max-width:600px;">

                    <!-- Header -->
                    <tr>
                        <td style="background-color:#292218;padding:28px 32px;text-align:center;">
                            @include('emails.partials.brand-mark')
                            <p style="color:#f5e9d6;margin:6px 0 0;font-size:13px;">Admin Panel - Account Recovery</p>
                        </td>
                    </tr>

                    <!-- Status Banner -->
                    <tr>
                        <td style="background-color:#eff6ff;border-bottom:1px solid #bfdbfe;padding:14px 32px;text-align:center;">
                            <p style="margin:0;font-size:13px;color:#1e40af;font-weight:600;">Password Reset Requested for Admin Account</p>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:32px;">
                            <h2 style="color:#1e3a8a;font-size:20px;margin:0 0 16px;font-weight:700;">Reset Your Admin Password</h2>
                            <p style="color:#374151;font-size:15px;line-height:1.7;margin:0 0 16px;">
                                Hi <strong>{{ $user->first_name }}</strong>,
                            </p>
                            <p style="color:#374151;font-size:15px;line-height:1.7;margin:0 0 24px;">
                                A password reset was requested for your Glowgirl Skincare Kenya admin account. Use the code below to set a new password. If you did not make this request, please secure your account immediately.
                            </p>

                            <!-- OTP Box -->
                            <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;margin-bottom:24px;">
                                <tr>
                                    <td style="padding:28px 24px;text-align:center;">
                                        <p style="margin:0 0 10px;font-size:12px;color:#73541b;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;">Your Password Reset Code</p>
                                        <p style="margin:0;font-size:38px;font-weight:700;color:#73541b;letter-spacing:10px;font-family:monospace;">{{ $otp }}</p>
                                        <p style="margin:14px 0 0;font-size:13px;color:#6b7280;">This code expires in <strong>15 minutes</strong>.</p>
                                    </td>
                                </tr>
                            </table>

                            <!-- Account Details -->
                            <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;margin-bottom:24px;">
                                <tr>
                                    <td style="padding:16px 20px;">
                                        <p style="margin:0 0 10px;font-size:12px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;">Account Details</p>
                                        <table width="100%" cellpadding="4" cellspacing="0">
                                            <tr>
                                                <td style="font-size:14px;color:#6b7280;width:120px;vertical-align:top;">Email</td>
                                                <td style="font-size:14px;color:#111827;font-weight:600;">{{ $user->email }}</td>
                                            </tr>
                                            <tr>
                                                <td style="font-size:14px;color:#6b7280;vertical-align:top;">Requested</td>
                                                <td style="font-size:14px;color:#111827;">{{ now()->format('d M Y, h:i A') }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <!-- Security Notice -->
                            <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#fef2f2;border:1px solid #fecaca;border-radius:6px;margin-bottom:24px;">
                                <tr>
                                    <td style="padding:14px 18px;">
                                        <p style="margin:0;font-size:13px;color:#b91c1c;line-height:1.6;">
                                            <strong>Security notice:</strong> If you did not request this reset, your admin credentials may be compromised. Contact your system administrator immediately and do not share this code with anyone.
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            <p style="color:#374151;font-size:14px;line-height:1.7;margin:0 0 24px;">
                                Need help? Contact us at <a href="{{ route('frontend.contact') }}" style="color:#73541b;text-decoration:none;font-weight:600;">our contact page</a>.
                            </p>

                            <p style="color:#374151;font-size:14px;margin:0;">
                                Best regards,<br>
                                <strong>The Glowgirl Skincare Kenya Team</strong>
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color:#f9fafb;border-top:1px solid #e5e7eb;padding:16px 32px;text-align:center;">
                            <p style="color:#9ca3af;font-size:12px;margin:0;line-height:1.6;">
                                This is an automated message &mdash; please do not reply to this email.<br>
                                &copy; {{ date('Y') }} Glowgirl Skincare Kenya. All rights reserved.
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
