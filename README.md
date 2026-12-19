# TıklaAl — Çok Satıcılı E-Ticaret Pazaryeri (Laravel 13 + React/Inertia)

Trendyol, Hepsiburada ve Amazon mimarisi baz alınarak geliştirilmiş **10 Haftalık Çok Satıcılı Pazaryeri** projesidir.

## Teknoloji Yığını

- **Backend:** PHP 8.3+, Laravel 13, Eloquent ORM, Action / Policy / Form Request mimarisi
- **Frontend:** React 19, Inertia.js v3, Tailwind CSS v4, Vite 8
- **Yetkilendirme & Medya:** `spatie/laravel-permission` (admin, seller, customer), `spatie/laravel-medialibrary`
- **Ödeme:** iyzico Sandbox 3D Secure entegrasyonu (test kartlarıyla)
- **REST API:** `/api/v1/*` Sanctum uyumlu Bearer Token kimlik doğrulama, API Resources, Rate Limiting, OpenAPI JSON + Postman Koleksiyonu
- **Performans & Kuyruk:** Vitrin/Kategori önbellekleme + otomatik invalidation, yazım hatasına toleranslı arama, veritabanı indeksleri, Database Queue (`jobs`), Cron (`schedule:run`)
- **Kalite & CI:** PHPUnit, Laravel Pint, GitHub Actions (`.github/workflows/ci.yml`)

---

## Hızlı Kurulum (Yerel Geliştirme)

```bash
git clone <repo-url>
cd "Lavarel ile E-ticaret Projesi"
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
npm install
npm run build
php artisan serve
```

Windows üzerinde tek tıkla başlatmak için proje kökündeki `siteyi_ac.bat` dosyasını çalıştırabilirsiniz (`http://127.0.0.1:8000`).

---

## Demo Hesaplar (Şifre: `password123`)

| Rol | E-posta | Panel Adresi | Yetki Özeti |
| --- | --- | --- | --- |
| **Yönetici (Admin)** | `admin@pazaryeri.com` | `/admin` | 9 modüllü yönetim paneli, satıcı onay, kategori/komisyon, raporlar, CSV dışa aktarım, yorum moderasyonu |
| **Satıcı (Seller)** | `satici1@pazaryeri.com` (.. `satici5`) | `/satici` | Mağaza yönetimi, ürün/varyant/stok CRUD, kendi alt siparişlerini kargolama, iade kararları, kazanç/hakediş raporu |
| **Müşteri (Customer)** | `musteri1@pazaryeri.com` (.. `musteri20`) | `/hesabim` | Arama, filtreleme, sepet, kupon, 3D Secure ödeme, sipariş takibi, 14 gün iade talebi, teslim sonrası yorum & puan |

---

## REST API v1 & Postman Koleksiyonu

- **OpenAPI 3.0 Şeması:** `GET /api/v1/docs`
- **Postman Koleksiyonu:** `docs/api/tiklaal-api-v1.postman_collection.json`
- **Başlıca Uç Noktalar:**
  - `POST /api/v1/auth/login` — Bearer token üretir (5 istek/dk rate limit)
  - `POST /api/v1/auth/register` — Yeni müşteri kaydı + Bearer token
  - `GET /api/v1/auth/me` & `POST /api/v1/auth/logout` — Profil ve token iptali (`auth:sanctum`)
  - `GET /api/v1/products?q=pegassus&per_page=10` — Sayfalı, yazım hatasına toleranslı ürün arama
  - `GET /api/v1/products/{slug}` — Tekil ürün ve varyant detayı
  - `GET /api/v1/categories` — Önbellekli kategori ağacı
  - `GET /api/v1/cart`, `POST /api/v1/cart/items`, `PATCH /api/v1/cart/items/{id}`, `DELETE /api/v1/cart/items/{id}` — Sepet yönetimi (`auth:sanctum`)
  - `GET /api/v1/orders`, `GET /api/v1/orders/{orderNumber}` — Sipariş listesi ve detayı (`auth:sanctum` + `OrderPolicy`)

---

## Güvenlik Kontrol Listesi (Hafta 10)

- **CSRF Koruması:** Tüm web formlarında aktif (`VerifyCsrfToken`), yalnızca harici iyzico callback istisnası tanımlı.
- **XSS Koruması:** React JSX ve Blade `{{ }}` otomatik kaçış (escaping) kullanır.
- **SQL Injection Koruması:** Tüm sorgular Eloquent ORM ve parametreli bind (`?`) ile çalışır.
- **Mass Assignment Koruması:** Tüm Eloquent modellerinde açık `$fillable` beyaz listesi tanımlıdır.
- **Dosya Yükleme Güvenliği:** Görsellerde MIME (`jpeg, png, webp`) ve boyut sınırı Form Request ile doğrulanır.
- **Rate Limiting:** Web giriş (`LoginRequest`), API giriş (`5/dk`) ve genel API (`60/dk`) hız sınırlamaları aktiftir.
- **Güvenlik Başlıkları:** `SecurityHeadersMiddleware` (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, HTTPS HSTS).

---

## Canlıya Alma (Production Deployment)

1. `.env.production.example` dosyasını `.env` olarak kopyalayıp `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...` ve MySQL bilgilerini girin.
2. `composer install --no-dev --optimize-autoloader && npm ci && npm run build`
3. `php artisan migrate --force && php artisan config:cache && php artisan route:cache && php artisan view:cache`
4. **Kuyruk İşçisi (Queue Worker):** `deploy/supervisor-queue.conf` dosyasını Supervisor'a ekleyin (`php artisan queue:work database --sleep=3 --tries=3`).
5. **Cron Görevi (`schedule:run`):** Sunucu crontab'ına şu satırı ekleyin:
   ```cron
   * * * * * cd /var/www/tiklaal && php artisan schedule:run >> /dev/null 2>&1
   ```

---

## Test ve Kod Kalitesi Komutları

```bash
# Kod stili kontrolü (Laravel Pint)
./vendor/bin/pint --test

# Tüm test paketi (Unit + Feature + API + Performans + Güvenlik + Final Akış)
php artisan test --compact
```
