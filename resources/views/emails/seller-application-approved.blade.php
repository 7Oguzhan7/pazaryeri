<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Satıcı Başvurunuz Onaylandı</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f8fafc; color: #0f172a; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 28px;">
        <h1 style="color: #059669; margin-top: 0;">Tebrikler, Mağazanız Onaylandı! 🎉</h1>
        <p>Merhaba <strong>{{ $seller->user?->name ?? 'Değerli İş Ortağımız' }}</strong>,</p>
        <p>
            <strong>{{ $seller->store_name }}</strong> mağazanız için yaptığınız TıklaAl satıcı başvurusu yönetici ekibimiz tarafından incelendi ve <strong>onaylandı</strong>.
        </p>
        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 12px; padding: 16px; margin: 20px 0; font-size: 14px;">
            <p style="margin: 0 0 6px;"><strong>Mağaza Adı:</strong> {{ $seller->store_name }}</p>
            <p style="margin: 0 0 6px;"><strong>Mağaza Adresi:</strong> {{ url('/magaza/' . $seller->slug) }}</p>
            <p style="margin: 0;"><strong>Vergi No:</strong> {{ $seller->tax_number }}</p>
        </div>
        <p>
            Artık <strong>Satıcı Yönetim Paneli</strong> üzerinden ürünlerinizi ekleyebilir, stoklarınızı yönetebilir ve gelen siparişlerinizi kargolayabilirsiniz.
        </p>
        <p style="margin-top: 24px;">
            <a href="{{ url('/satici') }}" style="display: inline-block; background: #ea580c; color: #ffffff; text-decoration: none; font-weight: bold; padding: 12px 20px; border-radius: 10px;">
                Satıcı Paneline Git →
            </a>
        </p>
    </div>
</body>
</html>
