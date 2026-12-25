# TıklaAl — Çok Satıcılı E-Ticaret Pazaryeri Final Proje Raporu

## 1. Proje Özeti ve Hedef

**TıklaAl**, Amazon, Hepsiburada ve Trendyol pazaryeri iş modeli temel alınarak **Laravel 13** ve **React 19 / Inertia.js v3** ile geliştirilmiş çok satıcılı bir e-ticaret platformudur. Sistem 3 temel rol üzerine kuruludur:

- **Müşteri (`/hesabim`):** Ürün arama/filtreleme, sepet, kupon, 3D Secure ödeme, sipariş takibi, 14 gün içinde iade talebi, teslim sonrası yorum & puanlama, favoriler ve adres defteri.
- **Satıcı (`/satici`):** Mağaza başvurusu, onaylı mağaza sayfası (`/magaza/{slug}`), ürün/varyant/stok yönetimi, yalnızca kendi alt siparişlerini hazırlama ve kargolama, iade onay/red, satış ve aylık hakediş raporu.
- **Yönetici / Admin (`/admin`):** 9 modüllü yönetim paneli (Kullanıcılar, Satıcılar & Başvuru Onayı, Kategoriler & Komisyon Oranları, Markalar, Ürünler, Siparişler & CSV Dışa Aktarım, Kuponlar, Bannerlar, Yorum Moderasyonu) ve finansal analitik dashboard.

---

## 2. Teknoloji Yığını ve Yazılım Mimarisi

| Katman | Teknoloji |
| --- | --- |
| Backend | PHP 8.3+, Laravel 13, Eloquent ORM |
| Frontend | React 19, Inertia.js v3, Tailwind CSS v4, Vite 8 |
| Kimlik & Yetki | Laravel Breeze akışları, `spatie/laravel-permission`, Policy sınıfları, çoklu sekme oturum izolasyonu |
| Medya | `spatie/laravel-medialibrary` (`thumb` ve `preview` dönüşümleri) |
| Ödeme | iyzico Sandbox 3D Secure entegrasyonu ve test kartları |
| REST API | `/api/v1/*` Sanctum uyumlu Bearer Token, API Resources, Rate Limiting, OpenAPI 3.0 + Postman Koleksiyonu |
| Performans & Kuyruk | `StorefrontCache` + otomatik invalidation, yazım hatasına toleranslı arama, veritabanı indeksleri, Queue Jobs (`GenerateAdminSalesReportJob`, `ProcessProductMediaJob`) |
| Test & CI/CD | PHPUnit (155 test), Laravel Pint, GitHub Actions (`.github/workflows/ci.yml`), Docker + Render |

### Mimari İlkeler
- **Thin Controllers & Action Sınıfları:** Tüm iş mantığı `app/Actions/*` altında toplanmıştır (`CompleteCheckoutOrderAction`, `TransitionSubOrderStatusAction`, `CalculateCommissionAction`, `TypoTolerantProductSearchAction`, `BuildAdminDashboardReportAction` vb.).
- **Form Request Doğrulama:** Tüm giriş doğrulamaları `app/Http/Requests/*` altında Türkçe mesajlarla yapılır.
- **Policy Tabanlı Yetkilendirme:** `ProductPolicy`, `OrderPolicy`, `SubOrderPolicy`, `OrderReturnPolicy`, `ReviewPolicy`, `AddressPolicy`, `CategoryPolicy`.
- **Zorunlu 3 Tasarım Kuralı:**
  1. Tüm parasal alanlar `decimal(10,2)` olarak saklanır, kuruş hassasiyeti korunur.
  2. Sipariş anındaki ürün adı, fiyat ve teslimat adresi JSON/kopya olarak `orders` ve `order_items` tablolarına dondurulur.
  3. Stok `product_variants` tablosundadır ve ödeme onayında `DB::transaction()` + `lockForUpdate()` ile düşülür.

---

## 3. Veritabanı Tasarımı (20 Tablo ER Diyagramı)

```mermaid
erDiagram
    users ||--o{ addresses : has
    users ||--o| sellers : owns
    users ||--o| carts : has
    users ||--o{ orders : places
    users ||--o{ reviews : writes
    users ||--o{ favorites : marks
    sellers ||--o{ products : lists
    sellers ||--o{ sub_orders : fulfills
    sellers ||--o{ seller_payouts : receives
    categories ||--o{ categories : parent
    categories ||--o{ products : contains
    brands ||--o{ products : labels
    products ||--o{ product_variants : has
    products ||--o{ media : attaches
    products ||--o{ reviews : receives
    products ||--o{ favorites : favorited_in
    carts ||--o{ cart_items : contains
    product_variants ||--o{ cart_items : selected_in
    coupons ||--o{ orders : applied_to
    orders ||--o{ sub_orders : splits_into
    orders ||--o{ payments : paid_by
    sub_orders ||--o{ order_items : contains
    product_variants ||--o{ order_items : ordered_as
    order_items ||--o| returns : refunded_by
    order_items ||--o| reviews : verified_by
```

> Ek sistem tabloları: `banners`, `notifications`, `personal_access_tokens`, `jobs`, `roles`/`model_has_roles` (Spatie).

---

## 4. 10 Haftalık Teslim Özeti ve Kabul Kriterleri

| Hafta | Kapsam | Doğrulanan Kabul Kriteri |
| --- | --- | --- |
| **H1** | Kurulum, 20 tablo migration, factory & seeder | `php artisan migrate:fresh --seed` hatasız (1 admin, 5 satıcı, 20 müşteri, 15 kategori, 160 gerçek fotoğraflı ürün) |
| **H2** | Kimlik, Spatie roller, mega menü, kategori CRUD | Müşteri `/admin` → `403`, Türkçe validasyon (`lang/tr`), DB mega menü |
| **H3** | Katalog, varyantlar, çoklu görsel, vitrin | Varyant değişince anlık fiyat/stok, N+1 sorgu yok (`preventLazyLoading`) |
| **H4** | Arama/filtreleme, satıcı başvurusu & paneli, mağaza | Satıcı A, Satıcı B ürününü düzenleyemez (`403`); URL filtre paylaşımı |
| **H5** | Sepet (misafir birleştirme), favori, adres, kupon | 7 birim test (ara toplam, kargo, indirim, genel toplam), süresi dolmuş kupon hatası |
| **H6** | Checkout, iyzico 3D Secure, alt sipariş, stok kilidi | 2 satıcılı sepet → 1 order + 2 sub_order; son 1 stok kilidi & idempotency testleri |
| **H7** | Durum Enum, kargo, bildirim, 14 gün iade, yorum | Satın almayan yorum formu göremez; geçersiz durum geçişi (`SubOrderStatusTest`) engellenir |
| **H8** | 9 modüllü admin paneli, kategori komisyonu, rapor & CSV | Admin cirosu == DB ödenmiş sipariş toplamı; komisyon birim testleri |
| **H9** | REST API v1, Postman/OpenAPI, cache, typo arama, queue | 1.000 ürünlü ana sayfa < 15 sorgu; Postman ile giriş → sepet → sipariş |
| **H10** | 155 test, güvenlik, GitHub Actions CI, Docker/Render | Final kabul senaryosu (kayıt → 2 satıcıdan alım → kargolama → admin raporu) hatasız |
| **Bonus** | +10 Puan Bonus Paketi (6 Görev) | Satıcıya Soru-Cevap, Bunu Alanlar Bunları Da Aldı, Fiyat Düşüşü E-postası, iyzico Taksit Tablosu, Satıcı PDF Fatura, TR/EN Dil Desteği |

---

## 5. REST API v1 Dokümantasyonu

- **OpenAPI 3.0.3 JSON:** `GET /api/v1/docs`
- **Postman Koleksiyonu:** `docs/api/tiklaal-api-v1.postman_collection.json`
- **Kimlik Doğrulama:** `Authorization: Bearer <token>` (`POST /api/v1/auth/login` üzerinden alınır)
- **Standart Hata Formatı:** `{ "success": false, "error": { "code": "...", "message": "...", "details": {} } }`
- **Hız Sınırı (Rate Limiting):** Giriş uç noktaları `5 istek/dk`, genel API `60 istek/dk`.

---

## 6. Güvenlik ve Performans Raporu

### Güvenlik Kontrol Listesi
- **CSRF:** Tüm web formlarında aktif (`VerifyCsrfToken`).
- **XSS:** React JSX ve Blade `{{ }}` otomatik kaçış.
- **SQL Injection:** Tamamen Eloquent ORM + parametreli sorgular.
- **Mass Assignment:** Tüm modellerde açık `$fillable` beyaz listesi.
- **Dosya Yükleme:** Görsellerde MIME tipi ve dosya boyutu Form Request ile denetlenir.
- **Rate Limiting & Güvenlik Başlıkları:** `SecurityHeadersMiddleware` (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `HSTS`).

### Performans Ölçümleri
- **1.000 Ürünlü Veritabanı Testi (`PerformanceAndTypoSearchTest`):** Ana sayfa soğuk önbellekte **< 15 sorgu**, sıcak önbellekte **< 5 sorgu** ile açılır.
- **Otomatik Önbellek Temizliği:** Ürün/kategori/banner/yorum değiştiğinde `StorefrontCache::flush()` otomatik tetiklenir.
- **Veritabanı İndeksleri:** `slug`, `seller_id`, `category_id`, `status`, `(seller_id, status)`, `(user_id, payment_status)`, `(product_id, stock)`.

---

## 7. Test ve CI/CD Özeti

- **Toplam Otomatik Test:** **155 PHPUnit Testi (1.437 assertion)** (Unit + Feature + API + Performans + Güvenlik + Final Akış + Bonuslar) — %100 başarılı.
- **Kod Kalitesi:** Laravel Pint (`./vendor/bin/pint --test`) — sıfır hata.
- **GitHub Actions:** Her `push` ve `pull_request` üzerinde otomatik build + Pint + PHPUnit çalışır (`.github/workflows/ci.yml` — `main` ve `develop` yeşil ✅).

---

## 8. Canlı Yayın, GitHub ve Demo Hesaplar

- **Canlı HTTPS URL:** `https://tiklaal-pazaryeri.onrender.com`
- **Canlı OpenAPI Dokümantasyonu:** `https://tiklaal-pazaryeri.onrender.com/api/v1/docs`
- **GitHub Reposu:** `https://github.com/7Oguzhan7/pazaryeri` (`main`, `develop`, `v1.0` etiketi)

**Tüm demo hesapların şifresi:** `password123`

| Rol | E-posta | Panel |
| --- | --- | --- |
| Yönetici (Admin) | `admin@pazaryeri.com` | `/admin` |
| Satıcı (Seller) | `satici1@pazaryeri.com` .. `satici5@pazaryeri.com` | `/satici` |
| Müşteri (Customer) | `musteri1@pazaryeri.com` .. `musteri20@pazaryeri.com` | `/hesabim` |

Canlı yayın için proje kökünde `Dockerfile`, `docker/entrypoint.sh` ve `render.yaml` hazırdır; Render üzerinde GitHub reposu bağlanarak doğrudan HTTPS ile yayınlanır.
