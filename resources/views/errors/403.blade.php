<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 — Erişim Yetkiniz Yok | TıklaAl</title>
    <script>
        (function () {
            try {
                var key = 'tiklaal_tab_id';
                if (!window.sessionStorage.getItem(key)) {
                    var tabId = (window.crypto && typeof window.crypto.randomUUID === 'function')
                        ? 'tab_' + window.crypto.randomUUID().replace(/-/g, '')
                        : 'tab_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);
                    window.sessionStorage.setItem(key, tabId);
                    document.cookie = 'tiklaal_active_tab=' + tabId + '; path=/; SameSite=Lax';
                    window.location.replace(window.location.href);
                }
            } catch (e) {}
        })();
    </script>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f8fafc; color: #0f172a; margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; }
        .card { max-width: 480px; width: 100%; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 24px; padding: 36px; text-align: center; box-shadow: 0 10px 25px rgba(15, 23, 42, 0.06); }
        .badge { display: inline-block; background: #fef2f2; color: #b91c1c; font-weight: 800; font-size: 12px; padding: 6px 14px; border-radius: 999px; }
        h1 { font-size: 24px; margin: 14px 0 8px; }
        p { font-size: 14px; color: #475569; line-height: 1.6; margin: 0 0 24px; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }
        .btn-primary { background: #f97316; color: #ffffff; text-decoration: none; font-weight: 700; font-size: 14px; padding: 12px 20px; border-radius: 12px; }
        .btn-secondary { background: #f1f5f9; color: #1e293b; text-decoration: none; font-weight: 700; font-size: 14px; padding: 12px 20px; border-radius: 12px; }
    </style>
</head>
<body>
    <div class="card">
        <span class="badge">403 · Yetkisiz Erişim</span>
        <h1>Bu Sayfaya Erişim Yetkiniz Yok</h1>
        <p>
            Mevcut hesabınızın rolü bu ekranı görüntülemek için yeterli değil.
            Farklı bir hesapla (Müşteri, Satıcı veya Yönetici) giriş yapmak için ana sayfaya dönebilirsiniz.
        </p>
        <div class="actions">
            <a href="{{ url('/') }}" class="btn-primary">← Ana Sayfaya Dön</a>
            <a href="{{ url('/login') }}" class="btn-secondary">Giriş Sayfası</a>
        </div>
    </div>
</body>
</html>
