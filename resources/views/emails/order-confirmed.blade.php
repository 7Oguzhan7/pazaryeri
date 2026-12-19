<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Sipariş Onayı — {{ $order->order_number }}</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f8fafc; color: #0f172a; padding: 24px;">
    <div style="max-width: 640px; margin: 0 auto; background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 28px;">
        <h1 style="color: #ea580c; margin-top: 0;">TıklaAl — Siparişiniz Alındı!</h1>
        <p>Merhaba <strong>{{ $order->user->name }}</strong>,</p>
        <p><strong>#{{ $order->order_number }}</strong> numaralı siparişiniz başarıyla oluşturuldu ve ödemeniz onaylandı. Satıcı mağazalar ürünlerinizi hazırlamaya başladı.</p>

        <div style="background: #fff7ed; border: 1px solid #fed7aa; border-radius: 12px; padding: 16px; margin: 20px 0;">
            <p style="margin: 0 0 6px; font-weight: bold;">Teslimat Adresi ({{ $order->address['title'] ?? 'Teslimat' }})</p>
            <p style="margin: 0; font-size: 14px;">
                {{ $order->address['full_address'] ?? '' }}<br>
                {{ $order->address['district'] ?? '' }} / {{ $order->address['city'] ?? '' }}
            </p>
        </div>

        @foreach ($order->subOrders as $subOrder)
            <div style="border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; margin-bottom: 16px;">
                <p style="margin: 0 0 10px; font-weight: bold; color: #1e293b;">
                    Mağaza: {{ $subOrder->seller->store_name }} (Alt Sipariş: {{ $subOrder->sub_order_number }})
                </p>
                <ul style="margin: 0; padding-left: 18px; font-size: 14px;">
                    @foreach ($subOrder->items as $item)
                        <li style="margin-bottom: 6px;">
                            {{ $item->product_name }} — {{ $item->quantity }} adet × {{ number_format((float) $item->price, 2, ',', '.') }} TL
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        <table style="width: 100%; border-top: 1px solid #e2e8f0; padding-top: 12px; font-size: 14px;">
            <tr>
                <td>Ara Toplam:</td>
                <td style="text-align: right;">{{ number_format((float) $order->subtotal, 2, ',', '.') }} TL</td>
            </tr>
            <tr>
                <td>Kargo:</td>
                <td style="text-align: right;">{{ number_format((float) $order->shipping, 2, ',', '.') }} TL</td>
            </tr>
            @if ((float) $order->discount > 0)
                <tr>
                    <td style="color: #059669;">Kupon İndirimi:</td>
                    <td style="text-align: right; color: #059669;">-{{ number_format((float) $order->discount, 2, ',', '.') }} TL</td>
                </tr>
            @endif
            <tr>
                <td style="font-weight: bold; font-size: 16px; padding-top: 8px;">Genel Toplam:</td>
                <td style="text-align: right; font-weight: bold; font-size: 16px; color: #ea580c; padding-top: 8px;">
                    {{ number_format((float) $order->total, 2, ',', '.') }} TL
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
