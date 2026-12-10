<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Order Received</title>
</head>
<body style="margin:0;padding:24px;background:#f5e9d6;font-family:Arial,Helvetica,sans-serif;color:#111827;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;margin:0 auto;background:#ffffff;border-radius:8px;overflow:hidden;">
        <tr>
            <td style="padding:24px 28px;background:#292218;color:#ffffff;">
                <h1 style="margin:0;font-size:22px;">New Order Received</h1>
                <p style="margin:8px 0 0;font-size:14px;">Hello {{ $adminName }}, a new order has been placed.</p>
            </td>
        </tr>
        <tr>
            <td style="padding:28px;">
                <p style="margin:0 0 18px;font-size:15px;">Order <strong>{{ $order->order_code }}</strong> requires your attention.</p>
                <h2 style="font-size:16px;margin:0 0 10px;">Customer</h2>
                <p style="margin:0 0 20px;line-height:1.6;">
                    {{ trim(($order->user->first_name ?? '') . ' ' . ($order->user->last_name ?? '')) ?: 'Customer' }}<br>
                    {{ $order->user->email ?? '-' }}<br>
                    {{ $order->phone ?? $order->user->phone ?? '-' }}
                </p>
                <h2 style="font-size:16px;margin:0 0 10px;">Delivery Address</h2>
                <p style="margin:0 0 20px;line-height:1.7;white-space:pre-line;">
                    {{ $locationName }}{{ $countyName !== '-' ? ', ' . $countyName : '' }}<br>
                    {{ $order->shipping_street_address ?: 'Street address not provided' }}
                </p>
                <h2 style="font-size:16px;margin:0 0 10px;">Order Summary</h2>
                <p style="margin:0 0 22px;line-height:1.7;">
                    Date: {{ $order->created_at?->format('d M Y, h:i A') ?? '-' }}<br>
                    Items: {{ $order->items->sum('quantity') }}<br>
                    Total: KES {{ number_format((float) $order->total, 2) }}<br>
                    Payment status: {{ ucfirst($order->payment_status ?? 'pending') }}
                </p>
                <p style="margin:0 0 20px;">
                    <a href="{{ route('manage.ecommerce.orders.show', $order->id) }}" style="display:inline-block;padding:12px 22px;background:#73541b;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:700;">View Order in Admin Panel</a>
                </p>
                <p style="margin:0;color:#6b7280;font-size:12px;">This is an automated order notification from Glowgirl Skincare Kenya.</p>
            </td>
        </tr>
    </table>
</body>
</html>
