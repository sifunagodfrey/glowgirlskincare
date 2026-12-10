<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Set up your Glowgirl account</title>
</head>
<body style="margin:0;background:#f5e9d6;color:#292218;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#ffffff;">
                    <tr>
                        <td align="center" style="background:#292218;padding:26px 20px;">
                            @include('emails.partials.brand-mark')
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:30px;">
                            <h1 style="margin:0 0 16px;font-size:24px;">Set up your password</h1>
                            <p style="line-height:1.6;">Hi {{ $user->first_name }}, your Glowgirl account has been created. Use the link below to choose your password.</p>
                            <p style="margin:24px 0;">
                                <a href="{{ $setupUrl }}" style="display:inline-block;background:#292218;color:#ffffff;border:1px solid #d4af37;border-radius:6px;padding:12px 20px;text-decoration:none;font-weight:bold;">Set My Password</a>
                            </p>
                            <p style="line-height:1.6;color:#58482c;font-size:14px;">The link expires in 48 hours and works once.</p>
                        </td>
                    </tr>
                    <tr><td align="center" style="background:#fcf6eb;padding:16px;font-size:12px;color:#58482c;">Glowgirl Skincare Kenya</td></tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
