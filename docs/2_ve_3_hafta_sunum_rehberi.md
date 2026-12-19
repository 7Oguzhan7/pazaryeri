# PazarYeri — 2., 3. ve 4. Hafta Sunum Rehberi

Bu rehber, proje gereksinim PDF'sindeki 2., 3. ve 4. hafta hedeflerini; bu
haftalarda uygulanan işleri, ilgili kod dosyalarını, doğrulama adımlarını ve
öğretmene yapılabilecek canlı sunum akışını bir arada açıklar. Sonraki haftalar
tamamlandıkça aynı dosyaya, en sondaki şablon kullanılarak yeni bir bölüm
eklenecektir. Önceki haftaların kayıtları silinmemelidir.

> **Sunumda doğru kapsamı anlatın:** Bu proje Laravel 13, Inertia.js ve React
> kullanır. PDF'deki Livewire ile varyant güncelleme kabul kriteri, mevcut React
> mimarisinde React durumu ile karşılanmıştır. Dördüncü hafta arama/filtre,
> satıcı başvurusu ve mağaza özelliklerini kapsar; beşinci haftaya bırakılan
> sepet yönetimi ve ödeme özellikleri tamamlanmış gibi sunulmamalıdır.

## İçindekiler

1. [Kısa proje anlatımı](#kısa-proje-anlatımı)
2. [2. hafta — Kimlik doğrulama, roller ve kategoriler](#2-hafta--kimlik-doğrulama-roller-ve-kategoriler)
3. [3. hafta — Ürün kataloğu ve vitrin](#3-hafta--ürün-kataloğu-ve-vitrin)
4. [4. hafta — Arama, filtreler ve satıcı yönetimi](#4-hafta--arama-filtreler-ve-satıcı-yönetimi)
5. [Öğretmene yapılacak demo akışı](#öğretmene-yapılacak-demo-akışı)
6. [Muhtemel sorular ve cevapları](#muhtemel-sorular-ve-cevapları)
7. [Doğrulama sonuçları ve sınırlar](#doğrulama-sonuçları-ve-sınırlar)
8. [Gelecek haftalar için kayıt şablonu](#gelecek-haftalar-için-kayıt-şablonu)

## Kısa proje anlatımı

> “PazarYeri, birden fazla mağazanın ürün listeleyebildiği çok satıcılı bir
> e-ticaret projesidir. Laravel tarafı veritabanı, doğrulama, roller ve iş
> kurallarını yönetir. Kullanıcı arayüzü React, Inertia.js ve Vite ile çalışır.
> İkinci haftada kimlik doğrulama, rol bazlı erişim ve kategori yönetimini;
> üçüncü haftada ürün vitrini, varyantlar, görseller ve sepete eklemeyi;
> dördüncü haftada arama/filtreleri, satıcı başvurusu ve mağaza yönetimini
> geliştirdim.”

**Teknoloji özeti:** PHP 8.3, Laravel 13, Inertia.js, React 19, Vite ve
Tailwind CSS 4. Proje geliştirme dalı `develop`'tur; `main` dalına doğrudan
geliştirme gönderilmez.

## 2. hafta — Kimlik doğrulama, roller ve kategoriler

PDF'deki hedef, kullanıcıların kimlikleri ve rolleri doğrultusunda sisteme
girebilmesi; yöneticinin kategori yönetebilmesi ve ortak mağaza düzeninin
kullanılmasıdır.

### Uygulama adımları

1. **Kimlik doğrulama akışları korundu.** Kayıt, giriş, çıkış, e-posta
   doğrulama, şifre sıfırlama ve doğrulanmış kullanıcı işlemleri Laravel
   tarafında yürütülür. İstek ve doğrulama kuralları sunucuda kalır; arayüz
   Inertia sayfalarına taşınmıştır.
   - Sunucu tarafı: `app/Http/Controllers/Auth/`,
     `app/Http/Controllers/ProfileController.php`,
     `routes/auth.php`
   - React sayfaları: `resources/js/Pages/Auth/`,
     `resources/js/Pages/Profile/Edit.jsx`
   - Ortak Inertia verileri: `app/Http/Middleware/HandleInertiaRequests.php`

2. **Üç temel rol kullanıldı:** `admin`, `seller` ve `customer`. Kayıt olan
   kullanıcıya müşteri rolü verilir. Roller Spatie Permission ile yönetilir;
   rol seed işlemi tekrar çalıştırılabilir şekilde tasarlanmıştır.
   - `app/Models/User.php`
   - `app/Listeners/AssignCustomerRole.php`
   - `database/seeders/RoleSeeder.php`
   - `database/seeders/DatabaseSeeder.php`

3. **Yönetici ve onaylı satıcı erişimleri sınırlandı.** Yönetim alanındaki
   rotalar yönetici rolü ister. Satıcı paneli kimlik doğrulama ve e-posta
   doğrulamasına ek olarak satıcının onaylı durumda olmasını denetler.
   - `routes/web.php`
   - `bootstrap/app.php`
   - `app/Http/Middleware/EnsureApprovedSeller.php`

4. **Kategori CRUD işlemleri tamamlandı.** Yönetici kategori ekleyebilir,
   düzenleyebilir, listeleyebilir ve güvenli koşullarda silebilir. Üst kategori,
   slug, sıralama ve komisyon oranı alanları desteklenir. İstek doğrulaması
   Form Request sınıflarındadır; controller işlemleri kategori Action
   sınıflarına devredilir.
   - `app/Http/Controllers/Admin/CategoryController.php`
   - `app/Http/Requests/Admin/`
   - `app/Actions/Categories/`
   - React yönetim sayfaları: `resources/js/Pages/Admin/Categories/`

5. **Ortak mağaza arayüzü ve kategori menüsü kuruldu.** Kategori hiyerarşisi
   veritabanından okunur ve Inertia sayfalarına aktarılır. Böylece menüye yeni
   kategori eklemek için JSX içinde sabit veri değiştirmek gerekmez.
   - `app/Http/Middleware/HandleInertiaRequests.php`
   - `resources/js/Components/Layout.jsx`

6. **Doğrulama metinleri Türkçeleştirildi.** Kullanıcıya gösterilen form ve
   framework doğrulama mesajları `lang/tr/` ve `lang/tr.json` içinden gelir.

7. **Davranışlar test edildi.** Kategori oluşturma/düzenleme/silme, erişim
   kontrolü, kimlik doğrulama ve menü davranışı feature testleriyle sınanır.
   Başlıca test konumları `tests/Feature/Admin/`,
   `tests/Feature/Auth/`, `tests/Feature/RoleAccessTest.php` ve
   `tests/Feature/StorefrontMegaMenuTest.php` dizin/dosyalarıdır.

### PDF kapsamı hakkında

2. hafta için bu projede satıcı başvurusu yönetimi değil, PDF'deki gibi
`/satici` alanına **yalnızca onaylı satıcıların erişmesi** uygulanmıştır.
Satıcı başvurusu formu ve admin onayı PDF'nin 4. hafta planındadır.

## 3. hafta — Ürün kataloğu ve vitrin

PDF'nin hedefi, ziyaretçinin ürünleri ana sayfa, kategori sayfası ve ürün
detayından gezebilmesidir. Ürün ve varyant tabloları önceki veritabanı
çalışmasında zaten bulunduğundan, mevcut şema tekrar oluşturulmamış; vitrin
özellikleri bu modellere bağlanmıştır.

### Uygulama adımları

1. **Ürün görselleri Media Library'ye bağlandı.** `Product` modeli Spatie
   Media Library kullanır. `products` koleksiyonuna yüklenen görseller için
   `thumb` ve `preview` dönüşümleri üretilir. Projedeki mevcut `media` tablosu
   uyumlu olduğundan ikinci bir media migration'ı eklenmemiştir.
   - `app/Models/Product.php`
   - Paket gereksinimi: `composer.json` ve `composer.lock`

2. **Çoklu görsel yükleme sınırlandırıldı.** Bir istekte en fazla 8 görsel,
   her görsel için en fazla 5 MB ve en fazla 5000 × 5000 piksel kabul edilir.
   İçerik ve dosya uzantısı birlikte doğrulanır. Yalnızca yöneticiler ve kendi
   ürününün sahibi olan onaylı satıcılar görsel yükleyebilir.
   - `app/Http/Requests/StoreProductImagesRequest.php`
   - `app/Policies/ProductPolicy.php`
   - `app/Http/Controllers/Storefront/ProductMediaController.php`
   - Rota: `routes/web.php`

3. **Ana sayfaya veritabanı destekli vitrin eklendi.**
   - Aktif banner'lar sıralı gösterilir; diskte olmayan banner görseli kırık
     görsel üretmez.
   - Ürün bulunan kategoriler öne çıkarılır.
   - “Çok satanlar” yalnızca ödenmiş ve iptal/iade edilmemiş satışlardan
     hesaplanır; satış yoksa uydurma popülerlik gösterilmez.
   - “Yeni gelenler” aktif, onaylı satıcıya ait ve stokta varyantı olan
     ürünlerden oluşur.
   - Sunucu sorguları: `app/Http/Controllers/Storefront/HomeController.php`
   - React arayüzü: `resources/js/Pages/Storefront/Home.jsx`
   - Kart bileşeni: `resources/js/Components/ProductCard.jsx`

4. **Kategori sayfası oluşturuldu.** `/kategori/{slug}` adresinde üst
   kategorinin ürünleri ve bir alt seviyedeki kategorilerin ürünleri birlikte
   listelenir. Sayfa başına 24 ürün gösterilir. Sıralama seçenekleri sunucu
   tarafında izin listesiyle sınırlandırılır:
   - `price_asc`: stoktaki varyantların indirim varsa indirimli fiyatına göre
     artan sıra.
   - `price_desc`: aynı etkin fiyata göre azalan sıra.
   - `newest`: en yeni ürün önce.
   - `rating`: en fazla onaylı değerlendirmeye sahip ürün önce; eşitlikte
     ortalama puan kullanılır.
   - `app/Http/Controllers/Storefront/CategoryPageController.php`
   - `resources/js/Pages/Storefront/Categories/Show.jsx`

5. **Ürün detay sayfası oluşturuldu.** `/urun/{slug}` adresi ürün galerisi,
   açıklama, kategori, satıcı adı, onaylı yorumlar, varyant, etkin fiyat ve
   stok bilgisini sunar.
   - `app/Http/Controllers/Storefront/ProductPageController.php`
   - `resources/js/Pages/Storefront/Products/Show.jsx`

6. **Varyant seçimi sayfa yenilemeden çalışır.** React seçilen varyantı
   istemci durumunda tutar; varyant değişince fiyat, indirim ve stok bilgisi
   ekranda hemen güncellenir. Bu, PDF'deki Livewire kabul kriterinin projedeki
   React + Inertia mimarisine uyarlanmış karşılığıdır.

7. **Sepet müşteri ve misafir alışverişine göre sınırlandırıldı.** Üye
   müşteriler kendi kullanıcı sepetini, misafirler oturum sepetini kullanır.
   Yönetici ve satıcı hesapları alışveriş yapamaz; bu kontrol sunucu tarafında
   da uygulanır. Aynı varyant tekrar eklenirse miktar artırılır. Ürün durumu,
   satıcı onayı ve stok yeniden doğrulanır.
   - `app/Models/User.php`
   - `app/Http/Controllers/Storefront/CartItemController.php`
   - `app/Http/Middleware/HandleInertiaRequests.php`
   - Rota: `POST /cart/items`

8. **Sepet görünür hale getirildi.** Üst menüdeki sepet bağlantısı gerçek
   ürün adedini gösterir. `/sepet` sayfası ürünleri, varyantı, satıcıyı,
   miktarı ve ara toplamı listeler. Ürün ekleme başarılı olduğunda kullanıcı
   doğrudan sepet sayfasına yönlendirilir.
   - `app/Http/Controllers/Storefront/CartPageController.php`
   - `resources/js/Pages/Storefront/Cart/Show.jsx`
   - `resources/js/Components/Layout.jsx`

9. **Satıcı görsel yönetimine panelinden ulaşır.** Onaylı satıcı paneli kendi
   ürünlerini listeler ve her ürünün görsel yükleme alanına bağlantı verir.
   Yükleme yetkisi ayrıca sunucu tarafındaki policy ile kontrol edilir;
   yöneticiler de ürün detay sayfasından görsel yükleyebilir.
   - `app/Http/Controllers/Seller/DashboardController.php`
   - `resources/js/Pages/Seller/Dashboard.jsx`
   - `app/Policies/ProductPolicy.php`

10. **N+1 sorgu riskini azaltmak için ilişkiler önceden yüklenir.** Ürün
   varyantı, medya, satıcı, kategori ve yorum verileri ilgili sorgularda
   eager loading ve aggregate sorgularıyla hazırlanır. Kategori ürün sayısı
   değişince sorgu adedi başına ürün artmamalıdır.
   - Feature testi: `tests/Feature/StorefrontCatalogTest.php`

### PDF kapsamı hakkında

Sepet sayfası ürünleri ve ara toplamı gösterir; sepetten miktar değiştirme,
ürün silme ve misafir sepetini giriş sonrası müşteri sepetiyle birleştirme,
favoriler, adres/kupon, checkout ve ödeme akışları sonraki haftaların
kapsamıdır. Görselleri olmayan seed ürünler arayüzde yer tutucu gösterir; bu,
gerçek ürün görseli değildir.

## 4. hafta — Arama, filtreler ve satıcı yönetimi

PDF'nin bu haftaki hedefleri; katalogda ürün bulmayı kolaylaştırmak, satıcı
başvurularını yönetici onayına bağlamak, satıcının kendi ürünlerini
yönetebilmesini sağlamak ve onaylı satıcıya herkese açık mağaza sayfası
sunmaktır.

### Uygulama adımları

1. **Ürün ve marka araması eklendi.** Ana sayfadaki arama ürün adında ve marka
   adında çalışır. Yazarken arama önerileri ayrı bir JSON rotasından alınır;
   sonuç sayısı sınırlandırılır ve istekler hız sınırlamasına tabidir.
   - `app/Http/Controllers/Storefront/HomeController.php`
   - `app/Http/Controllers/Storefront/SearchSuggestionController.php`
   - `resources/js/Components/Layout.jsx`
   - `resources/js/Pages/Storefront/Home.jsx`
   - Öneri rotası: `GET /arama/oneri`

2. **Katalog filtreleri eklendi.** Kategori, marka, en düşük/en yüksek fiyat,
   renk, beden ve en düşük puan filtreleri ürün kataloğunda kullanılabilir.
   Renk, beden ve fiyat koşulları aynı stok varyantına uygulanır; böylece bir
   varyantın rengiyle başka varyantın beden/fiyatı yanlışlıkla eşleştirilmez.
   Sayısal filtreler ve izin verilen sıralama değerleri sunucuda doğrulanır.
   - `app/Models/Product.php`
   - `app/Actions/Storefront/GetProductFilterOptions.php`
   - `app/Http/Requests/Storefront/CatalogFilterRequest.php`
   - `resources/js/Components/ProductFilters.jsx`
   - `resources/js/Pages/Storefront/Categories/Show.jsx`

3. **Filtre durumu URL'de korunur.** Arama/filtre değerleri sorgu
   parametreleridir; sayfa yenilendiğinde ve sayfalar arasında gezinirken
   seçili değerler korunur. Kategori sıralaması da aynı sorgu parametreleriyle
   birlikte çalışır.
   - `app/Http/Controllers/Storefront/CategoryPageController.php`
   - `app/Http/Controllers/Storefront/HomeController.php`

4. **Satıcı başvuru formu ve başvuru durumu eklendi.** Doğrulanmış kullanıcı
   başvuru formunu gönderir. Vergi numarası ve Türkiye IBAN'ı biçim ve
   sağlama kontrolünden geçer. Başvuru beklerken kullanıcı müşteri rolünde
   kalır; reddedilen başvuru düzeltilerek yeniden gönderilebilir.
   - `app/Http/Controllers/Seller/ApplicationController.php`
   - `app/Http/Requests/Seller/StoreSellerApplicationRequest.php`
   - `resources/js/Pages/Seller/Application.jsx`
   - Rota: `GET /satici-basvurusu`

5. **Yönetici onay/red ekranı eklendi.** Yönetici bekleyen başvuruları
   görüntüler; onaylama işlemi satıcı kaydı oluşturup rolü satıcıya geçirir.
   Red işlemi de başvuruyu ve gerekçeyi kaydeder. Onaydaki veritabanı
   değişiklikleri transaction içinde yapılır.
   - `app/Http/Controllers/Admin/SellerApplicationController.php`
   - `resources/js/Pages/Admin/SellerApplications/Index.jsx`
   - `app/Models/Seller.php`
   - Yönetici rotaları: `/admin/seller-applications`

6. **Satıcının ürün yönetimi eklendi.** Onaylı satıcı yeni ürün oluşturabilir,
   yalnızca kendisine ait ürünü düzenleyebilir veya silebilir; ürünü aktif/pasif
   yapabilir. Varyant SKU'su, fiyat, indirim fiyatı ve stok aynı formdan
   yönetilir. Başka satıcıya ait ürün/varyant kimlikleri sunucu tarafında
   reddedilir. Sipariş geçmişi olan ürün, ilişkili sipariş kayıtları korunarak
   pasife alınır.
   - `app/Http/Controllers/Seller/ProductController.php`
   - `app/Http/Requests/Seller/StoreProductRequest.php`
   - `app/Policies/ProductPolicy.php`
   - `resources/js/Components/SellerProductForm.jsx`
   - `resources/js/Pages/Seller/Products/`
   - Rotalar: `/satici/urunler`

7. **Herkese açık mağaza sayfası eklendi.** `/magaza/{slug}` yalnızca onaylı
   satıcılar için açılır ve o satıcının aktif, stokta bulunan ürünlerini
   gösterir. Ürün detayından satıcının mağazasına gidilebilir; onaysız veya
   bulunmayan mağaza herkese açık katalog olarak sunulmaz.
   - `app/Http/Controllers/Storefront/SellerStoreController.php`
   - `resources/js/Pages/Storefront/Store/Show.jsx`
   - Rota: `GET /magaza/{slug}`

8. **Haftanın davranışları feature testleriyle kapsandı.** Arama/filtre,
   URL parametreleri, başvuru ve yönetici kararı, satıcı ürün sahipliği,
   mağaza görünürlüğü ve stok koşulları otomatik olarak doğrulanır.
   - `tests/Feature/StorefrontSearchAndFiltersTest.php`
   - `tests/Feature/SellerApplicationTest.php`
   - `tests/Feature/SellerProductManagementTest.php`
   - `tests/Feature/PublicSellerStoreTest.php`

### 4. hafta demo akışı

1. Ana sayfadaki arama alanına ürün adı veya marka yazıp öneriyi gösterin.
2. Kategori sayfasında marka/fiyat/renk/beden/puan filtresi uygulayın; URL
   parametrelerinin ve sayfalama/sıralamanın korunduğunu gösterin.
3. Müşteri hesabıyla satıcı başvuru formunu doldurun; başvurunun beklemede
   olduğunu açıklayın.
4. Yönetici hesabıyla `/admin/seller-applications` sayfasında başvuruyu
   onaylayın veya reddedin; onayın kullanıcı rolünü değiştirdiğini belirtin.
5. Onaylı satıcı hesabıyla `/satici/urunler` sayfasında ürün ve stok
   varyantlarını yönetin. Ürün pasifken vitrine çıkmadığını, tekrar aktif
   edildiğinde mağaza sayfasında listelendiğini gösterin.
6. `/magaza/{slug}` sayfasını açıp mağaza ürünlerine gidin.

### 4. haftanın sınırları

Bu hafta ürün kataloğu, başvuru ve satıcı ürün yönetimini kapsar. Sipariş
oluşturma, checkout, ödeme ve kargo iş akışları burada tamamlanmış özellikler
değildir. Görsel yönetimi mevcut ürün detay ekranından çalışır; pasif ürünün
görsel bağlantısı gösterilmez, ürün önce yeniden yayına alınmalıdır.

## Öğretmene yapılacak demo akışı

Önerilen süre: **12 dakika**. Sunumdan önce uygulamayı ve veritabanını
hazırlayın; sunum sırasında çalışan yerel veritabanında `migrate:fresh`
çalıştırmayın, çünkü bu komut mevcut tabloları siler.

### Sunumdan önce

1. `develop` dalındaki son commit'i alın:
   ```powershell
   git checkout develop
   git pull origin develop
   ```
2. Gerekirse bağımlılıkları ve derlenmiş arayüzü hazırlayın:
   ```powershell
   composer install
   npm install
   npm run build
   ```
3. İlk kurulumda `.env` ve uygulama anahtarı hazırlandıktan sonra veritabanını
   yükleyin. `migrate:fresh` veritabanını sıfırladığı için yalnızca demo/test
   veritabanında kullanın:
   ```powershell
   php artisan migrate:fresh --seed
   ```
4. Uygulamayı başlatın:
   ```powershell
   php artisan serve
   ```
   Tarayıcı adresi: `http://127.0.0.1:8000`
5. Önceden yüklenmiş build dosyalarıyla çalışılacaksa ayrıca Vite dev sunucusu
   gerekmez. Arayüz üzerinde geliştirme yapılacaksa ikinci terminalde
   `npm run dev` çalıştırın.

### 12 dakikalık konuşma ve gösterim

| Süre | Gösterilecek bölüm | Anlatılacak nokta |
|---|---|---|
| 00:00–01:00 | Ana sayfa | Pazaryeri amacı ve Laravel + React/Inertia mimarisi |
| 01:00–02:30 | Giriş ve roller | Müşteri, yönetici ve onaylı satıcı erişim farkları |
| 02:30–04:00 | Kategori yönetimi | Yönetici kategori ekleme/düzenleme ve doğrulama |
| 04:00–05:00 | Ürün arama | Ürün/marka araması ve otomatik öneriler |
| 05:00–06:30 | Katalog filtreleri | Kategori, marka, fiyat, renk, beden, puan ve URL parametreleri |
| 06:30–07:30 | Ürün detayı ve sepet | Varyant fiyat/stok güncellemesi, görseller ve sepete ekleme |
| 07:30–08:30 | Satıcı başvurusu | Müşteri hesabıyla başvuru ve bekleyen durum |
| 08:30–09:30 | Yönetici onayı | Başvuruyu inceleme, onaylama/reddetme ve rol değişimi |
| 09:30–10:30 | Satıcı paneli | Ürün/varyant/stok yönetimi ve sahiplik sınırları |
| 10:30–11:15 | Mağaza sayfası | Slug ile mağaza adresi ve vitrindeki ürünler |
| 11:15–12:00 | Doğrulama ve kapanış | Test/build sonucu, sonraki hafta kapsamı |

### Demo sırasında önerilen sıra

1. Ana sayfada arama kutusuna ürün veya marka yazıp öneri listesini gösterin.
2. Kategoriye girip fiyat/marka/renk/beden/puan filtresi seçin; URL'deki
   sorgu parametrelerinin korunduğunu gösterin.
3. Bir ürün açıp varyantı değiştirin; fiyat ve stok bilgisinin yenilemesiz
   güncellendiğini ve ürünün sepete eklenebildiğini gösterin.
4. Müşteri hesabıyla satıcı başvurusu yapın. Onayı göstermek için ayrı bir
   tarayıcı profili/oturumunda yönetici hesabıyla bekleyen başvuruyu açın.
5. Onaylı satıcı hesabıyla `/satici/urunler` sayfasında kendi ürününü ve
   varyant stoklarını yönetin; başka satıcı ürünlerinin listelenmediğini
   belirtin.
6. Satıcı mağazasını `/magaza/{slug}` adresinde gösterin.
7. Terminalde `php artisan test --compact` ve `npm run build` sonuçlarını
   gösterin.

## Muhtemel sorular ve cevapları

**Soru: PDF'de Livewire yazıyor; neden React kullandınız?**
**Cevap:** “Önyüzü React ve Inertia kullanacak şekilde geliştirme kararı
verildi. Varyant değiştirme kabul kriterini Livewire yerine React'in yerel
durum yönetimiyle karşıladım; sunucuya yeni sayfa isteği göndermeden seçilen
varyantın fiyatı ve stoğu güncelleniyor.”

**Soru: Ürün puanı sıralaması nasıl çalışıyor?**
**Cevap:** “Yalnızca yönetici tarafından onaylanmış yorumlar hesaba katılıyor.
Önce yorum sayısı fazla olan ürün gösteriliyor; eşitlikte ortalama puan
kullanılıyor. SQL sıralama alanı kullanıcı girdisinden alınmıyor, izin
listesinden seçiliyor.”

**Soru: Çok satanlar verisi nereden geliyor?**
**Cevap:** “Ödenmiş sipariş kalemleri toplanıyor. İptal ve iade edilen alt
siparişler hesaba katılmıyor. Henüz satış yoksa sistem yapay satış üretmiyor;
boş durum mesajı gösteriyor.”

**Soru: Görsel yüklemesini herkes yapabilir mi?**
**Cevap:** “Hayır. Yönetici veya yalnızca kendi ürününün sahibi olan onaylı
satıcı yükleyebilir. Dosya içeriği, uzantısı, boyutu ve ölçüleri doğrulanır;
Media Library küçük resim ve önizleme türevlerini üretir.”

**Soru: N+1 olmadığını nasıl kontrol ettiniz?**
**Cevap:** “Ürün kartlarının ihtiyaç duyduğu ilişkiler sorguda önceden
yükleniyor. Feature testinde tek ürünlü ve çok ürünlü kategori isteğinin
sorgu sayısı karşılaştırılıyor. Bu proje testi sorgu adedinin ürün başına
artmamasını denetler; sunumda Debugbar ekran görüntüsü iddiasında
bulunmuyorum.”

**Soru: E-posta doğrulamasını gerçek SMTP ile denediniz mi?**
**Cevap:** “Otomatik testler e-posta doğrulama davranışını dış SMTP servisi
çağırmadan sınar. Yerel Mailpit kurulumu bu ortamda yapılmadı; SMTP ile canlı
gönderim doğrulanmış bir teslimat olarak sunulmuyor. README'de Mailpit
kurulum adımları bulunuyor.”

**Soru: Şu an tamamlanmayan alışveriş özellikleri neler?**
**Cevap:** “Dördüncü haftada satıcı başvurusu ve satıcı ürün yönetimi de
eklenmiştir. Sepet miktarını değiştirme/silme, misafir sepetini girişte
birleştirme, checkout, gerçek ödeme ve kargo/iade akışları sonraki haftaların
kapsamıdır; tamamlanmış gibi sunulmuyor.”

## Doğrulama sonuçları ve sınırlar

- Son doğrulamada tam Laravel test paketi: **89 test geçti, 639 assertion
  geçti**.
- `npm run build` üretim arayüzünü başarıyla derledi.
- `vendor/bin/pint --dirty --format agent` değiştirilmiş PHP dosyalarını
  biçimlendirdi.
- `git diff --check` temiz sonuçlandı.
- `composer validate --no-check-publish` Composer dosyalarını doğrular.
- `composer audit` mevcut kilit dosyasında `symfony/mime` için orta seviye bir
  güvenlik tavsiyesi bildirmiştir; bu durum 2./3. hafta uygulamasından önce de
  mevcuttu ve bu teslim kapsamında bağımlılık yükseltmesi yapılmamıştır.
- 2. hafta çalışmaları `816d3ec` commit'iyle; React/Inertia geçişi `49b45c6`
  commit'iyle `develop` dalındadır. Bu çalışma ağacındaki 3./4. hafta
  değişiklikleri ve sunum rehberi henüz commit edilip GitHub'a gönderilmedi.

## 5. hafta — Sepet, favoriler, adres ve kupon

PDF hedefi:
- Müşterinin alışverişe hazırlanması: satıcı bazlı gruplanmış sepet ve kargo hesabı, misafir sepetinin girişte birleşmesi, stok üst sınırı kontrolü, favoriler listesi, il/ilçe seçimli adres defteri ve indirim kuponu doğrulama/uygulama akışı.

Uygulanan adımlar:
1. **Kuruş hassasiyetinde saf sepet hesaplama motoru kuruldu (`CalculateCartTotalsAction`).** Fiyatlar `float` kullanılmadan kuruş (tam sayı) üzerinden hesaplanır. Ürünler satıcıya (`seller_id`) göre gruplanır; her satıcının alt toplamı 300,00 TL altındaysa `49,90 TL` kargo eklenir, `300,00 TL` ve üzerindeyse o satıcının kargosu `0,00 TL` (Ücretsiz) olur.
2. **Sepette adet değiştirme, ürün silme ve stok koruması eklendi.** Müşteri veya misafir sepetteki ürün adedini artırıp azaltabilir veya ürünü silebilir. `UpdateCartItemQuantityAction` ve `AddItemToCartAction`, `DB::transaction` ve `lockForUpdate()` kullanarak stoktan fazla ürün eklenmesini veya güncellenmesini engeller.
3. **Misafir sepetini giriş ve kayıt anında birleştirme (`MergeGuestCartAction`) eklendi.** Ziyaretçi giriş yapmadan sepete ürün eklediğinde sepet `session_id` ile saklanır. Giriş (`AuthenticatedSessionController`) veya kayıt (`RegisteredUserController`) sırasında `session()->regenerate()` çağrılmadan önce misafir oturum kimliği yakalanır ve sepetteki ürünler stok sınırını aşmayacak şekilde müşteri sepetiyle birleştirilir.
4. **Kupon doğrulama ve uygulama sistemi kuruldu (`ValidateCouponAction`, `CartCouponController`).** Yüzde (`yuzde`) ve sabit tutar (`tutar`) indirim tipleri, minimum sepet tutarı (`min_total`), başlangıç/bitiş tarihleri (`starts_at`, `ends_at`) ve kullanım sınırı (`usage_limit` / `used_count`) kontrol edilir. Süresi dolmuş kuponlar (`BITMIS50`) Türkçe doğrulama hatası döndürür.
5. **Kalp ikonlu favoriler sistemi eklendi (`ToggleFavoriteAction`, `FavoriteController`, `FavoritePageController`).** Ürün kartlarında ve ürün detay sayfasında kalp ikonu ile favoriye ekleme/çıkarma yapılır; `/hesabim/favoriler` sayfasında tüm favori ürünler listelenir.
6. **81 il ve ilçe doğrulamalı adres defteri ve `/hesabim` paneli oluşturuldu (`AddressController`, `AddressPolicy`, `StoreAddressRequest`).** Müşteri il seçtiğinde o ile ait ilçeler yüklenir; sunucu tarafında il-ilçe eşleşmesi doğrulanır. İlk eklenen adres otomatik varsayılan olur, varsayılan adres değiştirildiğinde diğer adreslerin varsayılan durumu kaldırılır. Başka müşterinin adresine erişim `AddressPolicy` ile `403` döndürür.

İlgili dosyalar:
- `app/Actions/Cart/CalculateCartTotalsAction.php`
- `app/Actions/Cart/ValidateCouponAction.php`
- `app/Actions/Cart/UpdateCartItemQuantityAction.php`
- `app/Actions/Cart/RemoveCartItemAction.php`
- `app/Actions/Cart/MergeGuestCartAction.php`
- `app/Actions/Storefront/ToggleFavoriteAction.php`
- `app/Actions/Account/SaveAddressAction.php`, `SetDefaultAddressAction.php`, `DeleteAddressAction.php`
- `app/Policies/AddressPolicy.php`
- `app/Http/Requests/Account/StoreAddressRequest.php`
- `config/locations.php`
- `resources/js/Pages/Storefront/Cart/Show.jsx`
- `resources/js/Pages/Account/Dashboard.jsx`, `Favorites.jsx`, `Addresses.jsx`
- `tests/Unit/CartCalculationTest.php`
- `tests/Feature/CartManagementTest.php`, `FavoriteManagementTest.php`, `AddressBookTest.php`

Kabul kriterleri ve doğrulama:
- Test: `tests/Unit/CartCalculationTest.php` içinde 7 birim testi (ara toplam, 300 TL altı/üstü kargo, çok satıcılı ayrı kargo, yüzde kupon, sabit tutar kupon tavanı, minimum tutar şartı, boş sepet) ve 5. hafta feature testleri geçer.
- Süresi dolmuş kupon: `/sepet` ekranında `BITMIS50` kuponu denendiğinde *"Bu kuponun kullanım süresi dolmuştur."* hata mesajı gösterilir.
- Canlı demo: Misafir sepeti oluşturma → giriş yapınca birleşme → farklı satıcılardan ürünlerle ayrı kargo hesabı → `BITMIS50` ve `BAHAR20` kupon testi → kalp ikonu ile favoriler → `/hesabim/adresler` ekranında il/ilçe seçerek varsayılan adres yönetimi.

Kapsam dışı veya ertelenen işler:
- Checkout sayfası, iyzico sandbox 3D Secure ödeme akışı, `orders` + `sub_orders` oluşturma ve ödeme anında stok/kupon düşümü 6. haftanın kapsamındadır.

Sunum konuşması:
> “Beşinci haftada müşterinin satın alma öncesi tüm hazırlık sürecini tamamladım. Misafir sepetini oturumda tutup giriş yapıldığında stok sınırını koruyarak müşteri sepetiyle birleştirdim. Sepette ürünleri satıcılara göre gruplayıp her mağaza için 300 TL ücretsiz kargo eşiğini ayrı ayrı hesapladım. Yüzde ve tutar bazlı kupon sistemini tarih, kullanım sınırı ve minimum sepet tutarı kontrolleriyle kurdum. Ayrıca kalp ikonlu favori listesini ve 81 il/ilçe doğrulamalı, `AddressPolicy` korumalı adres defterini `/hesabim` paneli altında devreye aldım ve sepet hesaplamalarını birim testleriyle doğruladım.”

## 6. hafta — Ödeme ve sipariş oluşturma

PDF hedefi:
- Sepetin gerçek siparişe dönüşmesi ve satıcılara bölünmesi: teslimat adresi seçimi, sipariş özeti ve Mesafeli Satış Sözleşmesi onaylı ödeme sayfası (`/odeme`), iyzico sandbox test kartlarıyla 3D Secure ve callback akışı, tek `DB::transaction` içinde `1` ana `orders` + satıcı başına `1` `sub_orders` oluşturma, `lockForUpdate()` ile stok düşme, kupon sayacını artırma, sepeti boşaltma, başarısız ödemede sıfır kayıt değişikliği, idempotency (çift tıklama koruması), kuyruğa (queue) sipariş onay e-postası gönderme ve `Siparişlerim` sayfaları.

Uygulanan adımlar:
1. **Veritabanı şeması ve modeller ödeme ve alt sipariş detayları için genişletildi.** `orders` tablosuna çift tıklama/tekrar gönderim koruması için benzersiz `idempotency_key`, ayrıca kullanılan kupon bilgisini izlemek için `coupon_id` ve `coupon_code` sütunları eklendi. `sub_orders` tablosuna her mağazanın kendi ürün ara toplamını (`subtotal`) ve kargo ücretini (`shipping_cost`) saklayan `decimal(10,2)` alanlar eklendi.
2. **iyzico Sandbox & 3D Secure ödeme servisi (`IyzicoSandboxGateway`) ve CSRF istisnası kuruldu.** Hem gerçek iyzico Sandbox REST API v2 (`IYZWSv2` HMAC-SHA256 imzalı `/payment/3dsecure/initialize` ve `/payment/3dsecure/auth`) hem de çevrimdışı/sunum ortamında kesintisiz çalışan yerleşik iyzico Sandbox 3D Secure simülatörü desteklendi. Resmi iyzico başarılı test kartı (`5528 7900 0000 0008`), yetersiz bakiye/ret kartı (`5526 0800 0000 0004`) ve SMS OTP (`284562`) doğrulaması eklendi; dış banka POST dönüşleri için `odeme/iyzico/callback` rotası `bootstrap/app.php` içinde CSRF istisnasına alındı.
3. **Atomik sipariş bölme, `lockForUpdate()` stok kilidi ve idempotency motoru (`CompleteCheckoutOrderAction`) yazıldı.** `Cache::lock` ve tek bir `DB::transaction` içinde:
   - `idempotency_key` kontrol edilerek aynı ödemenin iki kez sipariş üretmesi engellenir.
   - `product_variants` satırları `lockForUpdate()` ile kilitlenir; son 1 stoklu ürünü iki kişi aynı anda almaya çalıştığında ikinci işlem stok yetersizliğiyle reddedilir ve stok asla negatife düşmez.
   - Teslimat adresi `orders.address` JSON sütununa, ürün adı ve birim fiyatı ise `order_items` tablosuna **anlık kopya (frozen snapshot)** olarak yazılır.
   - `1` adet `orders` kaydı, sepetteki her satıcı mağaza için `1` adet `sub_orders` (`status = 'onay_bekliyor'`), `order_items` ve `payments` (`provider = 'iyzico'`, `status = 'basarili'`) kayıtları oluşturulur; varyant stokları düşülür, kupon `used_count` değeri artırılır ve müşterinin sepeti boşaltılır.
4. **Başarısız ödeme koruması ve kuyruk (queue) tabanlı sipariş onay e-postası eklendi.** Kart reddedildiğinde, SMS şifresi yanlış girildiğinde veya işlem iptal edildiğinde `/odeme/hata` ekranına yönlendirme yapılır ve veritabanında hiçbir kayıt (sipariş, stok, kupon, sepet) değişmez. Başarılı ödemede `OrderConfirmedMail` (`implements ShouldQueue`) `->afterCommit()` ile veritabanı işlemi kesinleştikten sonra kuyruğa atılır.
5. **Ödeme, 3D Secure, Hata ve `Siparişlerim` arayüzleri ile `OrderPolicy` yetkilendirmesi tamamlandı.** `/odeme` ekranına adres seçimi (ve sayfa içinden hızlı adres ekleme), tek tıkla iyzico test kartı doldurma butonları, mağaza paketleri önizlemesi ve zorunlu **Mesafeli Satış Sözleşmesi** onay kutusu eklendi. `/hesabim/siparisler` ve `/hesabim/siparisler/{order:order_number}` sayfaları `OrderPolicy` ile korunarak müşterinin yalnızca kendi siparişlerini ve satıcı bazlı alt sipariş paketlerini görmesi sağlandı.

İlgili dosyalar:
- `database/migrations/2026_12_10_000001_add_checkout_columns_to_orders_and_sub_orders_table.php`
- `app/Actions/Checkout/IyzicoSandboxGateway.php`
- `app/Actions/Checkout/CompleteCheckoutOrderAction.php`
- `app/Actions/Checkout/CheckoutException.php`
- `app/Http/Controllers/Storefront/CheckoutController.php`
- `app/Http/Controllers/Account/OrderController.php`
- `app/Http/Requests/Storefront/CheckoutPaymentRequest.php`
- `app/Policies/OrderPolicy.php`
- `app/Mail/OrderConfirmedMail.php`, `resources/views/emails/order-confirmed.blade.php`
- `resources/js/Pages/Storefront/Checkout/Show.jsx`, `ThreeDSecure.jsx`, `Failed.jsx`
- `resources/js/Pages/Account/Orders/Index.jsx`, `Show.jsx`
- `tests/Feature/CheckoutAndOrderTest.php`

Kabul kriterleri ve doğrulama:
- Test: `tests/Feature/CheckoutAndOrderTest.php` içindeki 7 kapsamlı feature testi (2 satıcılı sepette `1 orders` + `2 sub_orders` üretimi, son 1 stoklu üründe eşzamanlı iki alıcı yarış koşulu koruması, başarısız ödemede sıfır veritabanı değişikliği, idempotency çift gönderim koruması, Mesafeli Satış Sözleşmesi zorunluluğu, fiyat/adres snapshot değişmezliği ve `OrderPolicy` `403` kontrolü) dahil toplam **116 test (904 assertion)** geçer.
- Build/lint: `npm run build` ve `vendor/bin/pint --dirty --format agent` hatasız tamamlandı.
- Canlı demo: İki farklı mağazadan ürün ekleme → `/sepet` üzerinden `/odeme` sayfasına geçiş → Mesafeli Satış Sözleşmesi kontrolü → önce **Yetersiz Bakiye Test Kartı** ile `/odeme/hata` ve sepetin korunduğunu gösterme → ardından **Başarılı iyzico Test Kartı** + `284562` 3D Secure SMS onayı ile sipariş oluşturma → `/hesabim/siparisler/{orderNumber}` ekranında `1` ana siparişin `2` satıcı alt siparişine bölündüğünü gösterme.

Kapsam dışı veya ertelenen işler:
- Satıcının kendi panelinden alt sipariş durumunu (`onay_bekliyor` → `hazirlaniyor` → `kargolandi` → `teslim_edildi`) ilerletmesi, kargo firması/takip numarası girmesi ve müşterinin iptal/14 gün iade talebi akışları 7. haftanın kapsamındadır.

Sunum konuşması:
> “Altıncı haftada sepetin gerçek bir çok satıcılı pazaryeri siparişine dönüşmesini sağladım. Ödeme sayfasında teslimat adresi seçimini, satıcı bazlı paket özetini, iyzico sandbox test kartlarıyla 3D Secure banka doğrulamasını ve zorunlu Mesafeli Satış Sözleşmesi onayını kurdum. Callback onayı geldiğinde tek bir `DB::transaction` ve `lockForUpdate()` satır kilidi içinde ürün stoklarını güvenli şekilde düşüp 1 ana sipariş ve sepetteki her mağaza için ayrı birer alt sipariş (`sub_orders`) oluşturdum; fiyat ve adres bilgilerini sipariş anındaki haliyle sabitledim ve onay e-postasını kuyruğa attım. Ödeme reddedildiğinde ise veritabanında hiçbir kaydın değişmemesini ve `idempotency_key` ile çift tıklamada mükerrer sipariş oluşmamasını feature testleriyle doğruladım.”

## 7. hafta — Sipariş yönetimi, kargo, iade ve yorumlar

PDF hedefi:
- Satın almadan sonraki sipariş yaşam döngüsünü tamamlamak: Enum tabanlı alt sipariş durum geçişleri (`Onay bekliyor` → `Hazırlanıyor` → `Kargoya verildi` → `Teslim edildi`; ayrıca `İptal` ve `İade`), satıcı panelinde alt sipariş listesi ve kargo firması/takip numarası girişi, her durum değişikliğinde müşteriye e-posta ve site içi bildirim (`Laravel Notifications`), teslim edilen üründe 14 gün içinde iade talebi açma ve satıcı onay/reddi, yalnızca teslim edilmiş ürünü satın alanların yorum ve 1–5 puan yazabilmesi ve admin onayından sonra ürün sayfasında ortalama puanla görünmesi.

Uygulanan adımlar:
1. **Enum tabanlı durum geçiş makinesi (`SubOrderStatus` ve `ReturnStatus`) ile veritabanı şeması kuruldu.** `SubOrderStatus` PHP 8.3 Backed Enum sınıfında her durumun izin verdiği sonraki durumlar `allowedTransitions()` ve `canTransitionTo()` ile tanımlandı; geriye dönüş veya adım atlama içeren geçersiz geçişler (ör. `Teslim edildi` → `Hazırlanıyor` veya `Onay bekliyor` → `Teslim edildi`) kesin olarak engellendi. Laravel `notifications` tablosu, `sub_orders` üzerinde `shipped_at`/`delivered_at`, `returns` üzerinde `seller_note`/`decided_at` ve `reviews` üzerinde tekil `order_item_id` kısıtı eklendi.
2. **Satıcı panelinde alt sipariş ve kargo yönetimi (`/satici/siparisler`) oluşturuldu.** `SubOrderController`, `SubOrderPolicy`, `UpdateSubOrderStatusRequest` ve `TransitionSubOrderStatusAction` ile her satıcının yalnızca kendi mağazasına ait alt siparişleri görmesi sağlandı. `Kargoya verildi` durumuna geçişte kargo firması ve takip numarası zorunlu tutuldu; iptal edilen paketlerde varyant stokları `lockForUpdate()` ile geri yüklendi.
3. **Laravel Notifications ile çift kanallı (`database` + `mail`) bildirim sistemi devreye alındı.** `SubOrderStatusChangedNotification` ve `ReturnRequestDecisionNotification` sınıfları hem e-posta hem de site içi veritabanı bildirimi üretir. Üst menüye okunmamış bildirim rozetli zil ikonu (`🔔`) ve `/hesabim/bildirimler` sayfası (`NotificationController`) eklendi.
4. **14 gün yasal süreli kolay iade talebi ve satıcı karar akışı (`/satici/iadeler`) eklendi.** Müşteri yalnızca teslim edilmiş (`delivered_at`) ürün kalemi için teslim tarihinden itibaren **14 gün içinde** iade talebi açabilir (`CreateOrderReturnAction`); 15. gün ve sonrasında veya teslimat öncesinde iade talebi hem arayüzde hem sunucuda reddedilir. Satıcı `/satici/iadeler` ekranından iadeyi onayladığında (`DecideOrderReturnAction`) varyant stoğu geri yüklenir, alt sipariş `iade` durumuna geçer ve müşteriye bildirim gider.
5. **Teslimat şartlı ürün yorum/puan sistemi ve yönetici yorum moderasyonu (`/admin/reviews`) tamamlandı.** `ProductPageController` ve `ReviewPolicy` sayesinde ürünü satın almamış veya henüz teslim almamış kullanıcılar ürün sayfasında yorum formunu göremez (`canReview = false`) ve doğrudan POST isteği atarlarsa `403 Forbidden` alırlar. Teslim alan müşterinin yazdığı yorum `is_approved = false` olarak kaydedilir; yönetici `/admin/reviews` ekranından onayladığında (`ModerateReviewAction`) vitrin önbelleği temizlenir ve yorum ile güncel ortalama puan ürün sayfasında yayınlanır.

İlgili dosyalar:
- `database/migrations/2026_12_10_000002_add_week7_lifecycle_columns_and_notifications_table.php`
- `app/Enums/SubOrderStatus.php`, `app/Enums/ReturnStatus.php`
- `app/Actions/Orders/TransitionSubOrderStatusAction.php`, `CreateOrderReturnAction.php`, `DecideOrderReturnAction.php`
- `app/Actions/Reviews/CreateProductReviewAction.php`, `ModerateReviewAction.php`
- `app/Notifications/SubOrderStatusChangedNotification.php`, `ReturnRequestDecisionNotification.php`
- `app/Policies/SubOrderPolicy.php`, `OrderReturnPolicy.php`, `ReviewPolicy.php`
- `app/Http/Requests/Seller/UpdateSubOrderStatusRequest.php`, `DecideOrderReturnRequest.php`
- `app/Http/Requests/Account/StoreOrderReturnRequest.php`, `app/Http/Requests/Storefront/StoreProductReviewRequest.php`
- `app/Http/Controllers/Seller/SubOrderController.php`, `ReturnRequestController.php`
- `app/Http/Controllers/Account/OrderReturnController.php`, `SubOrderCancelController.php`, `NotificationController.php`
- `app/Http/Controllers/Storefront/ProductReviewController.php`, `app/Http/Controllers/Admin/ReviewModerationController.php`
- `resources/js/Pages/Seller/Orders/Index.jsx`, `resources/js/Pages/Seller/Returns/Index.jsx`
- `resources/js/Pages/Account/Notifications.jsx`, `resources/js/Pages/Account/Orders/Show.jsx`
- `resources/js/Pages/Storefront/Products/Show.jsx`, `resources/js/Pages/Admin/Reviews/Index.jsx`
- `tests/Unit/SubOrderStatusTest.php`, `tests/Feature/OrderLifecycleReturnAndReviewTest.php`

Kabul kriterleri ve doğrulama:
- Test: `tests/Unit/SubOrderStatusTest.php` (3 birim testi) ve `tests/Feature/OrderLifecycleReturnAndReviewTest.php` (8 feature testi: kargo takip ve `mail`+`database` bildirimleri, site içi bildirim okuma, `Teslim edildi → Hazırlanıyor` geçersiz durum geçişi engeli, satıcılar arası `403` izolasyonu, 14 gün içinde iade ve stok geri yükleme, 14 gün sonrası/teslim öncesi iade engeli, satın almamış/teslim almamış kullanıcıda yorum formunun gizlenmesi ve `403` engeli, admin onayı sonrası ortalama puan hesabı) dahil toplam **127 test (1.077 assertion)** geçer.
- Build/lint: `npm run build` ve `vendor/bin/pint --dirty --format agent` hatasız tamamlandı.
- Canlı demo: Satıcı hesabıyla `/satici/siparisler` ekranında paketi `Hazırlanıyor` → kargo firması ve takip kodu girerek `Kargoya Verildi` → `Teslim Edildi` yapma → Müşteri hesabında üst menüdeki `🔔` bildirim zilini ve 4 adımlı kargo çubuğunu gösterme → Ürünü satın almamış hesapta yorum formunun çıkmadığını, teslim alan müşteride ise yorum formunun açıldığını gösterip puan/yorum gönderme → Admin hesabıyla `/admin/reviews` ekranından yorumu onaylayıp ürün sayfasında ortalama puanı gösterme → Müşteri hesabından 14 gün iade talebi açıp satıcı panelinden `/satici/iadeler` üzerinden onaylama.

Kapsam dışı veya ertelenen işler:
- Filament tabanlı tam admin paneli, kategori bazlı komisyon raporları, günlük/30 günlük ciro grafikleri, satıcı aylık hakediş listesi ve Excel/CSV sipariş dışa aktarma 8. haftanın kapsamındadır.

Sunum konuşması:
> “Yedinci haftada satın alma sonrasındaki tüm sipariş yaşam döngüsünü tamamladım. Alt sipariş durum geçişlerini `SubOrderStatus` PHP Enum sınıfıyla tanımlayarak `Teslim edildi → Hazırlanıyor` gibi geçersiz geçişleri hem iş katmanında hem testlerle engelledim. Satıcı paneline kendi alt siparişlerini yönetme, kargo firması ve takip numarası girme ekranlarını ekledim; her durum değişikliğinde Laravel Notifications ile müşteriye hem e-posta hem de üst menüdeki zil ikonundan takip edilen site içi bildirim gönderdim. Teslim edilen ürünlerde 14 günlük yasal süre kontrolüyle kolay iade açma ve satıcı onay/red sürecini kurdum. Son olarak, ürün değerlendirme formunu yalnızca ürünü satın alıp teslim alan müşterilere açtım ve yönetici onayından sonra ürün sayfasındaki ortalama puana yansımasını sağladım.”

## 8. hafta — Admin paneli ve raporlar

PDF hedefi:
- Platformun uçtan uca yönetilebilir olması ve finansal raporlama: 9 yönetim modüllü Admin Paneli (kullanıcılar, satıcılar, kategoriler, markalar, ürünler, siparişler, kuponlar, banner, yorumlar), satıcı başvurusu onaylandığında satıcıya onay e-postası gönderimi, kategori bazlı komisyon oranı hesabı (ör. Elektronik `%8`, Giyim `%15`), Admin Dashboard (toplam ciro, günlük ciro, sipariş sayısı, yeni üye, en çok satan 10 ürün, son 30 günün satış grafiği), Satıcı Dashboard (kendi brüt cirosu, komisyon kesintisi, net kazancı ve aylık hakediş listesi) ve siparişlerin Excel/CSV olarak dışa aktarılması.

Uygulanan adımlar:
1. **Kategori bazlı kuruş hassasiyetinde komisyon hesaplayıcısı (`CalculateCommissionAction`) kuruldu.** Fiyatlar `float` kullanılmadan tam sayı kuruş ve basis-point aritmetiğiyle işlenir. Her sipariş kaleminin komisyonu kendi ürününün kategori komisyon oranından (ör. Elektronik `%8.00`, Giyim & Moda `%15.00`) hesaplanır ve ödeme anında (`CompleteCheckoutOrderAction`) her `sub_orders` kaydına `commission_amount` ve `seller_amount` olarak kaydedilir.
2. **Satıcı başvurusu onay e-postası (`SellerApplicationApprovedMail`) eklendi.** `ReviewSellerApplicationAction::approve()` içinde satıcı başvurusu onaylandığında `ShouldQueue` arayüzlü onay e-postası `->afterCommit()` ile satıcının e-posta adresine gönderilir.
3. **9 Modüllü Birleşik Admin Yönetim Paneli (`AdminNav` + 9 Modül) oluşturuldu.** PDF’teki alternatif kendi panelimiz mimarisine uygun olarak React/Inertia üzerinde tüm yönetim ekranları tamamlandı:
   - `Genel Bakış & Raporlar` (`/admin`), `Siparişler & Detay` (`/admin/orders`), `Satıcılar & Başvurular` (`/admin/sellers` ve `/admin/seller-applications`), `Kategoriler & Komisyon` (`/admin/categories`), `Markalar` (`/admin/brands`), `Ürünler` (`/admin/products`), `Kuponlar` (`/admin/coupons`), `Bannerlar` (`/admin/banners`), `Yorumlar` (`/admin/reviews`), `Kullanıcılar` (`/admin/users`).
4. **Admin Dashboard Analitik Raporları (`BuildAdminDashboardReportAction`) ve Excel/CSV Dışa Aktarma (`ExportOrdersCsvAction`) eklendi.** Admin panelindeki **Toplam Ciro**, veritabanındaki `payment_status = 'odendi'` siparişlerin kuruş-tam toplamıyla birebir eşleşir. Günlük ciro, platform komisyon geliri, yeni üye sayıları, etkileşimli **Son 30 Günün Satış Grafiği** ve **En Çok Satan 10 Ürün** tablosu eklendi. `/admin/orders/export` rotası Türkçe Excel uyumlu UTF-8 BOM’lu CSV dosyası indirir.
5. **Satıcı Dashboard Finansal Özeti ve Aylık Hakediş Listesi (`BuildSellerFinancialReportAction`) eklendi.** `/satici` ekranında her onaylı mağaza kendi brüt cirosunu, kategori bazlı komisyon kesintisini, net kazancını ve `YYYY-MM` dönem bazlı **Aylık Hakediş Listesi**ni (`seller_payouts` entegrasyonuyla) görüntüler.

İlgili dosyalar:
- `app/Actions/Orders/CalculateCommissionAction.php`
- `app/Actions/Admin/BuildAdminDashboardReportAction.php`, `ExportOrdersCsvAction.php`, `ReviewSellerApplicationAction.php`
- `app/Actions/Seller/BuildSellerFinancialReportAction.php`
- `app/Mail/SellerApplicationApprovedMail.php`, `resources/views/emails/seller-application-approved.blade.php`
- `app/Http/Requests/Admin/StoreBrandRequest.php`, `StoreCouponRequest.php`, `StoreBannerRequest.php`
- `app/Http/Controllers/Admin/DashboardController.php`, `UserController.php`, `SellerController.php`, `BrandController.php`, `ProductController.php`, `OrderController.php`, `CouponController.php`, `BannerController.php`
- `app/Http/Controllers/Seller/DashboardController.php`
- `resources/js/Components/AdminNav.jsx`
- `resources/js/Pages/Admin/Dashboard.jsx`, `Users/Index.jsx`, `Sellers/Index.jsx`, `Brands/Index.jsx`, `Products/Index.jsx`, `Orders/Index.jsx`, `Orders/Show.jsx`, `Coupons/Index.jsx`, `Banners/Index.jsx`
- `resources/js/Pages/Seller/Dashboard.jsx`
- `tests/Unit/CommissionCalculationTest.php`, `tests/Feature/AdminPanelAndReportsTest.php`

Kabul kriterleri ve doğrulama:
- Test: `tests/Unit/CommissionCalculationTest.php` (6 birim testi: `%8` Elektronik, `%15` Giyim, karma kategorili tek alt sipariş, kuruş yuvarlama bütünlüğü, `%0` oran ve geçersiz oran engeli) ve `tests/Feature/AdminPanelAndReportsTest.php` (6 feature testi: Admin toplam cirosunun DB ödenmiş siparişler toplamıyla birebir eşleşmesi, ödeme anında kategori bazlı komisyon kaydı, satıcı onay e-postası, satıcı ciro/komisyon/aylık hakediş tablosu, UTF-8 BOM CSV sipariş dışa aktarma ve 9 admin modülü + `403` yetki kontrolü) dahil toplam **139 test (1.184 assertion)** geçer.
- Build/lint: `npm run build` ve `vendor/bin/pint --dirty --format agent` hatasız tamamlandı.

Kapsam dışı veya ertelenen işler:
- Laravel Sanctum ile `/api/v1/...` token tabanlı REST API uçları, API dokümantasyonu, Laravel Scout yazım hatası toleranslı arama ve 1.000 ürünlü performans kıyaslaması 9. haftanın kapsamındadır.

Sunum konuşması:
> “Sekizinci haftada platformun tüm yönetim modüllerini ve finansal raporlama altyapısını tamamladım. Komisyon hesabını `CalculateCommissionAction` ile kuruş hassasiyetinde kategori bazlı hale getirdim; örneğin Elektronik ürünlerinde `%8`, Giyim ürünlerinde `%15` komisyon her alt siparişte otomatik hesaplanıp kaydediliyor ve birim testleriyle doğrulanıyor. Admin panelinde kullanıcılar, satıcılar, kategoriler, markalar, ürünler, siparişler, kuponlar, bannerlar ve yorumlar modüllerini tek çatı altında topladım; satıcı onaylandığında otomatik onay e-postası gönderdim ve siparişler için Excel uyumlu CSV dışa aktarma ekledim. Admin Dashboard’da veritabanındaki ödenmiş siparişlerle birebir tutan ciro kartlarını, 30 günlük satış grafiğini ve en çok satan 10 ürünü; Satıcı Dashboard’da ise mağazanın kendi cirosunu, komisyon kesintisini, net kazancını ve aylık hakediş tablosunu devreye aldım.”

## Gelecek haftalar için kayıt şablonu

Her yeni haftanın kodu ve testleri tamamlandıktan sonra, bu şablon kopyalanıp
bu dosyanın sonuna eklenmelidir. Henüz yapılmamış haftalar boş/plan olarak
kalmalı; tamamlanmış gibi işaretlenmemelidir.

```markdown
## [N]. hafta — [PDF'deki hafta başlığı]

PDF hedefi:
- ...

Uygulanan adımlar:
1. ...
2. ...

İlgili dosyalar:
- `...`

Kabul kriterleri ve doğrulama:
- Test: ...
- Build/lint: ...
- Canlı demo: ...

Kapsam dışı veya ertelenen işler:
- ...

Sunum konuşması:
> “...”

Commit/push:
- Commit: ...
- Dal: `develop`
```

**Gelecek haftalarda izlenecek sıra:** PDF gereksinimini önce kontrol et;
uygulama ve testleri tamamla; test/build sonuçlarını kaydet; bu dosyaya yeni
hafta bölümünü ekle; README'deki sunum rehberi bağlantısını koru; ardından
kullanıcı talep ettiğinde değişiklikleri `develop` dalına commit edip GitHub'a
push et.
