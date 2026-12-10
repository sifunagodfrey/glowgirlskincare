<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f5e9d6;font-family:Arial,Helvetica,sans-serif;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f5e9d6;padding:30px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color:#ffffff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);max-width:600px;">

                    {{-- ---------------
                    -- Header
                    -- --------------- --}}
                    <tr>
                        <td style="background-color:#292218;padding:28px 32px;text-align:center;">
                            @include('emails.partials.brand-mark')
                            <p style="color:#f5e9d6;margin:6px 0 0;font-size:13px;">Newsletter</p>
                        </td>
                    </tr>

                    {{-- ---------------
                    -- Subject Banner
                    -- --------------- --}}
                    <tr>
                        <td style="background-color:#fcf6eb;border-bottom:1px solid #e5d6b9;padding:14px 32px;text-align:center;">
                            <p style="margin:0;font-size:14px;color:#58482c;font-weight:700;">{{ $subject }}</p>
                        </td>
                    </tr>

                    {{-- ---------------
                    -- Body
                    -- --------------- --}}
                    <tr>
                        <td style="padding:32px;">
                            <div style="color:#374151;font-size:15px;line-height:1.8;">
                                {!! nl2br(e($bodyMessage)) !!}
                            </div>

                            <hr style="border:none;border-top:1px solid #e5e7eb;margin:28px 0;">

                            <p style="color:#374151;font-size:14px;margin:0;">
                                Warm regards,<br>
                                <strong>The Glowgirl Skincare Kenya Team</strong>
                            </p>
                        </td>
                    </tr>

                    {{-- ---------------
                    -- Footer
                    -- --------------- --}}
                    <tr>
                        <td style="background-color:#f9fafb;border-top:1px solid #e5e7eb;padding:16px 32px;text-align:center;">
                            <p style="color:#9ca3af;font-size:12px;margin:0;line-height:1.6;">
                                You are receiving this email because you subscribed to Glowgirl Skincare Kenya newsletters.<br>
                                <a href="{{ $unsubscribeUrl }}" style="color:#73541b;text-decoration:underline;">Unsubscribe from the newsletter</a>.<br>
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
