<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Media;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Seller;
use App\Models\SubOrder;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with required Week 1-4 deliverables and rich demo data.
     */
    public function run(): void
    {
        $this->command?->info('🚀 Seeder başlatılıyor: 1 Admin, 5 Satıcı, 20 Müşteri, 15 Kategori, 100 Ürün...');

        $this->call(RoleSeeder::class);

        // ==========================================
        // 1. ADMİN OLUŞTURMA (1 Adet)
        // ==========================================
        $admin = User::firstOrCreate(
            ['email' => 'admin@pazaryeri.com'],
            [
                'name' => 'Pazaryeri Sistem Yöneticisi',
                'phone' => '05550000001',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );
        $admin->syncRoles('admin');

        // ==========================================
        // 2. SATICILAR OLUŞTURMA (5 Adet)
        // ==========================================
        $sellerStores = [
            ['name' => 'Teknoloji Dünyası A.Ş.', 'slug' => 'teknoloji-dunyasi', 'tax' => '1234567890', 'iban' => 'TR120006200000000000000001', 'rate' => 8.50],
            ['name' => 'Moda & Trend Mağazacılık', 'slug' => 'moda-trend', 'tax' => '2345678901', 'iban' => 'TR230006200000000000000002', 'rate' => 12.00],
            ['name' => 'Ev & Yaşam Konsept', 'slug' => 'ev-yasam-konsept', 'tax' => '3456789012', 'iban' => 'TR340006200000000000000003', 'rate' => 10.00],
            ['name' => 'Sporium Outdoor', 'slug' => 'sporium-outdoor', 'tax' => '4567890123', 'iban' => 'TR450006200000000000000004', 'rate' => 9.50],
            ['name' => 'Güzellik & Kozmetik Merkezi', 'slug' => 'guzellik-kozmetik', 'tax' => '5678901234', 'iban' => 'TR560006200000000000000005', 'rate' => 15.00],
        ];

        $sellers = [];
        foreach ($sellerStores as $index => $store) {
            $sellerNum = $index + 1;
            $user = User::firstOrCreate(
                ['email' => "satici{$sellerNum}@pazaryeri.com"],
                [
                    'name' => "Satıcı Yetkilisi {$sellerNum}",
                    'phone' => "0555100000{$sellerNum}",
                    'password' => Hash::make('password123'),
                    'email_verified_at' => now(),
                ]
            );

            $seller = Seller::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'store_name' => $store['name'],
                    'slug' => $store['slug'],
                    'tax_number' => $store['tax'],
                    'iban' => $store['iban'],
                    'status' => 'onayli',
                    'commission_rate' => $store['rate'],
                ]
            );
            $user->syncRoles('seller');
            $sellers[] = $seller;
        }

        // ==========================================
        // 3. MÜŞTERİLER OLUŞTURMA (20 Adet) & ADRESLER
        // ==========================================
        $turkishNames = [
            'Ahmet Yılmaz', 'Mehmet Demir', 'Ayşe Kaya', 'Fatma Çelik', 'Mustafa Şahin',
            'Emine Yıldız', 'Ali Öztürk', 'Zeynep Aydın', 'Hüseyin Özdemir', 'Hatice Arslan',
            'Murat Doğan', 'Elif Kılıç', 'İbrahim Aslan', 'Büşra Çetin', 'Hasan Kara',
            'Seda Koç', 'Burak Kurt', 'Merve Özkan', 'Caner Şimşek', 'Gizem Polat',
        ];

        $cities = [
            ['city' => 'İstanbul', 'district' => 'Kadıköy'],
            ['city' => 'İstanbul', 'district' => 'Beşiktaş'],
            ['city' => 'Ankara', 'district' => 'Çankaya'],
            ['city' => 'İzmir', 'district' => 'Karşıyaka'],
            ['city' => 'Bursa', 'district' => 'Nilüfer'],
            ['city' => 'Antalya', 'district' => 'Muratpaşa'],
        ];

        $customers = [];
        for ($i = 1; $i <= 20; $i++) {
            $name = $turkishNames[$i - 1] ?? "Müşteri {$i}";
            $customer = User::firstOrCreate(
                ['email' => "musteri{$i}@pazaryeri.com"],
                [
                    'name' => $name,
                    'phone' => sprintf('0532%07d', $i * 11111),
                    'password' => Hash::make('password123'),
                    'email_verified_at' => now(),
                ]
            );
            $customer->syncRoles('customer');
            $customers[] = $customer;

            $cityData = $cities[($i - 1) % count($cities)];
            Address::firstOrCreate(
                ['user_id' => $customer->id, 'title' => 'Ev Adresim'],
                [
                    'city' => $cityData['city'],
                    'district' => $cityData['district'],
                    'full_address' => "{$cityData['district']} Mah. Atatürk Cad. No:{$i} Daire:4",
                    'is_default' => true,
                ]
            );
        }

        // ==========================================
        // 4. KATEGORİLER (15 Adet - 5 Ana + 10 Alt Kategori)
        // ==========================================
        $categoryTree = [
            'Elektronik' => [
                'commission_rate' => 8.00,
                'children' => ['Telefon & Aksesuar', 'Bilgisayar, Tablet & TV'],
            ],
            'Giyim & Moda' => [
                'commission_rate' => 15.00,
                'children' => ['Kadın & Erkek Giyim', 'Ayakkabı & Çanta'],
            ],
            'Ev & Yaşam' => [
                'commission_rate' => 10.00,
                'children' => ['Mobilya & Dekorasyon', 'Mutfak Gereçleri'],
            ],
            'Spor & Outdoor' => [
                'commission_rate' => 10.00,
                'children' => ['Fitness & Kondisyon', 'Outdoor Giyim & Kamp'],
            ],
            'Kozmetik & Kişisel Bakım' => [
                'commission_rate' => 15.00,
                'children' => ['Parfüm & Deodorant', 'Cilt Bakımı & Makyaj'],
            ],
        ];

        $allCategories = [];
        $sortOrder = 1;

        foreach ($categoryTree as $parentName => $data) {
            $parentCat = Category::firstOrCreate(
                ['slug' => Str::slug($parentName)],
                [
                    'name' => $parentName,
                    'parent_id' => null,
                    'commission_rate' => $data['commission_rate'],
                    'sort' => $sortOrder++,
                ]
            );
            $allCategories[] = $parentCat;

            foreach ($data['children'] as $childName) {
                $childCat = Category::firstOrCreate(
                    ['slug' => Str::slug($childName)],
                    [
                        'name' => $childName,
                        'parent_id' => $parentCat->id,
                        'commission_rate' => $data['commission_rate'],
                        'sort' => $sortOrder++,
                    ]
                );
                $allCategories[] = $childCat;
            }
        }

        // ==========================================
        // 5. MARKALAR (Brands)
        // ==========================================
        $brandNames = ['Apple', 'Samsung', 'Xiaomi', 'Nike', 'Adidas', 'Philips', 'Sony', 'Zara', 'IKEA', 'L\'Oreal', 'Sporium'];
        $brands = [];
        foreach ($brandNames as $bName) {
            $brands[] = Brand::firstOrCreate(
                ['slug' => Str::slug($bName)],
                [
                    'name' => $bName,
                    'logo' => 'brands/'.Str::slug($bName).'.png',
                ]
            );
        }

        // ==========================================
        // 6. ÜRÜNLER (100 Adet) & VARYANTLARI & GÖRSELLERİ
        // ==========================================
        $sampleProductTemplates = [
            ['name' => 'iPhone 15 Pro Max 256GB', 'cat' => 'Telefon & Aksesuar', 'brand' => 'Apple', 'price' => 74999.00, 'img' => '/images/products/smartphone.svg', 'colors' => ['Naturel Titanyum', 'Siyah Titanyum', 'Mavi Titanyum']],
            ['name' => 'Galaxy S24 Ultra 512GB', 'cat' => 'Telefon & Aksesuar', 'brand' => 'Samsung', 'price' => 68499.00, 'img' => '/images/products/smartphone.svg', 'colors' => ['Titanyum Gri', 'Titanyum Siyah']],
            ['name' => 'Redmi Note 13 Pro 256GB', 'cat' => 'Telefon & Aksesuar', 'brand' => 'Xiaomi', 'price' => 14999.00, 'img' => '/images/products/smartphone.svg', 'colors' => ['Siyah', 'Yeşil', 'Mavi']],
            ['name' => 'MacBook Pro 14 M3 Chip 16GB', 'cat' => 'Bilgisayar, Tablet & TV', 'brand' => 'Apple', 'price' => 64999.00, 'img' => '/images/products/laptop.svg', 'colors' => ['Uzay Grisi', 'Gümüş']],
            ['name' => 'Galaxy Tab S9 FE Android Tablet', 'cat' => 'Bilgisayar, Tablet & TV', 'brand' => 'Samsung', 'price' => 15999.00, 'img' => '/images/products/laptop.svg', 'colors' => ['Gri', 'Nane Yeşili']],
            ['name' => 'OLED 65 Inç 4K Smart TV', 'cat' => 'Bilgisayar, Tablet & TV', 'brand' => 'Sony', 'price' => 52000.00, 'img' => '/images/products/laptop.svg', 'colors' => ['Siyah']],
            ['name' => 'Bluetooth ANC Kablosuz Kulaklık', 'cat' => 'Bilgisayar, Tablet & TV', 'brand' => 'Sony', 'price' => 8499.00, 'img' => '/images/products/audio.svg', 'colors' => ['Siyah', 'Gümüş']],
            ['name' => 'AirPods Pro 2. Nesil USB-C', 'cat' => 'Telefon & Aksesuar', 'brand' => 'Apple', 'price' => 9299.00, 'img' => '/images/products/audio.svg', 'colors' => ['Beyaz']],

            ['name' => 'Air Zoom Pegasus Koşu Ayakkabısı', 'cat' => 'Ayakkabı & Çanta', 'brand' => 'Nike', 'price' => 3899.00, 'img' => '/images/products/sneakers.svg', 'sizes' => ['41', '42', '43', '44'], 'colors' => ['Siyah/Beyaz', 'Mavi']],
            ['name' => 'Ultraboost Light Spor Ayakkabı', 'cat' => 'Ayakkabı & Çanta', 'brand' => 'Adidas', 'price' => 4599.00, 'img' => '/images/products/sneakers.svg', 'sizes' => ['40', '41', '42', '43'], 'colors' => ['Beyaz', 'Siyah']],
            ['name' => 'Slim Fit Klasik Erkek Gömlek', 'cat' => 'Kadın & Erkek Giyim', 'brand' => 'Zara', 'price' => 1199.00, 'img' => '/images/products/apparel.svg', 'sizes' => ['S', 'M', 'L', 'XL'], 'colors' => ['Beyaz', 'Açık Mavi']],
            ['name' => 'Oversize Kapüşonlu Sweatshirt', 'cat' => 'Kadın & Erkek Giyim', 'brand' => 'Nike', 'price' => 2499.00, 'img' => '/images/products/apparel.svg', 'sizes' => ['M', 'L', 'XL'], 'colors' => ['Gri Melanj', 'Siyah']],
            ['name' => 'Kruvaze Yünlü Kadın Kaban', 'cat' => 'Kadın & Erkek Giyim', 'brand' => 'Zara', 'price' => 3999.00, 'img' => '/images/products/apparel.svg', 'sizes' => ['S', 'M', 'L'], 'colors' => ['Camel', 'Siyah']],
            ['name' => 'Yüksek Bel Slim Kadın Jean', 'cat' => 'Kadın & Erkek Giyim', 'brand' => 'Zara', 'price' => 1499.00, 'img' => '/images/products/apparel.svg', 'sizes' => ['36', '38', '40'], 'colors' => ['Açık Mavi', 'Koyu İndigo']],
            ['name' => 'Deri Omuz Çantası Günlük Seri', 'cat' => 'Ayakkabı & Çanta', 'brand' => 'Zara', 'price' => 1899.00, 'img' => '/images/products/bag.svg', 'colors' => ['Kahverengi', 'Siyah']],

            ['name' => 'Ergonomik Çalışma Masası ve Koltuğu', 'cat' => 'Mobilya & Dekorasyon', 'brand' => 'IKEA', 'price' => 7499.00, 'img' => '/images/products/furniture.svg', 'colors' => ['Beyaz', 'Meşe']],
            ['name' => 'Modern İskandinav Kitaplık 5 Raflı', 'cat' => 'Mobilya & Dekorasyon', 'brand' => 'IKEA', 'price' => 3299.00, 'img' => '/images/products/furniture.svg', 'colors' => ['Beyaz', 'Antrasit']],
            ['name' => 'Airfryer XXL Sıcak Hava Fritözü', 'cat' => 'Mutfak Gereçleri', 'brand' => 'Philips', 'price' => 5999.00, 'img' => '/images/products/appliance.svg', 'colors' => ['Siyah Altın', 'Beyaz']],
            ['name' => 'Tam Otomatik Espresso Kahve Makinesi', 'cat' => 'Mutfak Gereçleri', 'brand' => 'Philips', 'price' => 13499.00, 'img' => '/images/products/appliance.svg', 'colors' => ['Gümüş', 'Mat Siyah']],
            ['name' => '12 Kişilik Porselen Yemek Takımı', 'cat' => 'Mutfak Gereçleri', 'brand' => 'IKEA', 'price' => 4500.00, 'img' => '/images/products/appliance.svg', 'colors' => ['Mat Beyaz']],

            ['name' => 'Manyetik Katlanabilir Kondisyon Bisikleti', 'cat' => 'Fitness & Kondisyon', 'brand' => 'Sporium', 'price' => 8999.00, 'img' => '/images/products/fitness.svg', 'colors' => ['Siyah-Kırmızı']],
            ['name' => 'Ayarlanabilir Dambıl Ağırlık Seti 20kg', 'cat' => 'Fitness & Kondisyon', 'brand' => 'Sporium', 'price' => 2499.00, 'img' => '/images/products/fitness.svg', 'colors' => ['Siyah']],
            ['name' => '4 Kişilik Su Geçirmez Kamp Çadırı', 'cat' => 'Outdoor Giyim & Kamp', 'brand' => 'Sporium', 'price' => 4899.00, 'img' => '/images/products/outdoor.svg', 'colors' => ['Haki Yeşili', 'Turuncu']],
            ['name' => 'Termal Dağcılık ve Yürüyüş Matı', 'cat' => 'Outdoor Giyim & Kamp', 'brand' => 'Sporium', 'price' => 229.00, 'img' => '/images/products/outdoor.svg', 'colors' => ['Mavi', 'Yeşil']],

            ['name' => 'Kalıcı Kadın Parfümü EDP 100ml', 'cat' => 'Parfüm & Deodorant', 'brand' => 'L\'Oreal', 'price' => 3299.00, 'img' => '/images/products/perfume.svg', 'colors' => ['Orijinal']],
            ['name' => 'Odunsu Erkek Parfümü EDT 100ml', 'cat' => 'Parfüm & Deodorant', 'brand' => 'L\'Oreal', 'price' => 2799.00, 'img' => '/images/products/perfume.svg', 'colors' => ['Klasik']],
            ['name' => 'Hyaluronik Asit Yoğun Nemlendirici Serum', 'cat' => 'Cilt Bakımı & Makyaj', 'brand' => 'L\'Oreal', 'price' => 219.00, 'img' => '/images/products/skincare.svg', 'colors' => ['30ml', '50ml']],
            ['name' => 'Suya Dayanıklı Hacim Veren Maskara', 'cat' => 'Cilt Bakımı & Makyaj', 'brand' => 'L\'Oreal', 'price' => 189.00, 'img' => '/images/products/skincare.svg', 'colors' => ['Ekstra Siyah']],
        ];

        $catMap = [];
        foreach ($allCategories as $cat) {
            $catMap[$cat->name] = $cat->id;
        }

        $brandMap = [];
        foreach ($brands as $b) {
            $brandMap[$b->name] = $b->id;
        }

        $seededProducts = [];
        $targetTotal = 100;
        $templateCount = count($sampleProductTemplates);

        for ($i = 1; $i <= $targetTotal; $i++) {
            $template = $sampleProductTemplates[($i - 1) % $templateCount];
            $seller = $sellers[($i - 1) % count($sellers)];

            $suffix = ($i > $templateCount) ? ' Seri '.(intval($i / $templateCount) + 1) : '';
            $productName = $template['name'].$suffix;
            $slug = Str::slug($productName).'-'.$i;

            $categoryId = $catMap[$template['cat']] ?? $allCategories[0]->id;
            $brandId = $brandMap[$template['brand']] ?? null;

            $product = Product::firstOrCreate(
                ['slug' => $slug],
                [
                    'seller_id' => $seller->id,
                    'category_id' => $categoryId,
                    'brand_id' => $brandId,
                    'name' => $productName,
                    'description' => "Bu ürün yüksek kalite standartlarına uygun olarak üretilmiş olup, {$seller->store_name} resmi mağaza garantisi altındadır.\n\n• Orijinal kutusunda ve faturalı gönderim\n• 14 gün içinde koşulsuz kolay iade imkanı\n• Özenli paketleme ve hızlı kargo",
                    'status' => 'aktif',
                ]
            );
            $seededProducts[] = $product;

            $colors = $template['colors'] ?? ['Standart'];
            $sizes = $template['sizes'] ?? [null];

            $variantIndex = 1;
            foreach ($colors as $color) {
                foreach ($sizes as $size) {
                    $sku = sprintf('SKU-%03d-%d', $product->id, $variantIndex++);
                    $price = $template['price'] + (($variantIndex - 1) * 50);
                    $discountPrice = ($variantIndex % 2 === 0) ? ($price * 0.88) : null;

                    ProductVariant::firstOrCreate(
                        ['sku' => $sku],
                        [
                            'product_id' => $product->id,
                            'color' => ($color === 'Standart' ? null : $color),
                            'size' => $size,
                            'price' => number_format($price, 2, '.', ''),
                            'discount_price' => $discountPrice ? number_format($discountPrice, 2, '.', '') : null,
                            'stock' => ($i === 6) ? 1 : (25 + (($i * 7 + $variantIndex) % 80)),
                        ]
                    );
                }
            }

            Media::updateOrCreate(
                [
                    'model_type' => Product::class,
                    'model_id' => $product->id,
                    'collection_name' => 'products',
                ],
                [
                    'uuid' => (string) Str::uuid(),
                    'name' => Str::slug($productName),
                    'file_name' => basename($template['img']),
                    'mime_type' => 'image/svg+xml',
                    'disk' => 'public',
                    'size' => 4096,
                    'manipulations' => [],
                    'custom_properties' => ['public_url' => $template['img']],
                    'generated_conversions' => [],
                    'responsive_images' => [],
                    'order_column' => 1,
                ]
            );
        }

        // ==========================================
        // 7. ÖRNEK SİPARİŞLER & ONAYLI YORUMLAR (Vitrin İçin)
        // ==========================================
        $reviewComments = [
            'Ürün beklediğimden çok daha kaliteli çıktı. Paketleme harikaydı, mağazaya teşekkürler.',
            'Fiyat/performans açısından piyasadaki en iyi seçeneklerden biri. Kargo 24 saatte ulaştı.',
            'Orijinal ve faturalı ürün. Renk ve malzeme kalitesi görseldekiyle birebir aynı.',
            'Çok memnun kaldım, günlük kullanımda gerçekten fark yaratıyor. Tavsiye ederim.',
            'Hızlı teslimat ve ilgili satıcı. İndirimde yakalamışken kaçırmayın derim.',
            'Uzun araştırmalar sonucu aldım, beklentimi fazlasıyla karşıladı.',
        ];

        for ($orderIdx = 0; $orderIdx < 12; $orderIdx++) {
            $product = $seededProducts[$orderIdx];
            $variant = $product->variants()->first();
            $customer = $customers[$orderIdx % count($customers)];

            if (! $variant) {
                continue;
            }

            $quantity = ($orderIdx % 4) + 2;
            $unitPrice = (float) $variant->active_price;
            $lineTotal = number_format($unitPrice * $quantity, 2, '.', '');
            $orderNumber = sprintf('DEMO-ORD-%04d', $orderIdx + 1);

            $order = Order::firstOrCreate(
                ['order_number' => $orderNumber],
                [
                    'user_id' => $customer->id,
                    'address' => [
                        'title' => 'Ev Adresim',
                        'city' => 'İstanbul',
                        'district' => 'Kadıköy',
                        'full_address' => 'Kadıköy Mah. Atatürk Cad. No:10',
                    ],
                    'subtotal' => $lineTotal,
                    'discount' => '0.00',
                    'shipping' => '0.00',
                    'total' => $lineTotal,
                    'payment_status' => 'odendi',
                ]
            );

            $subOrder = SubOrder::firstOrCreate(
                ['sub_order_number' => sprintf('DEMO-SUB-%04d', $orderIdx + 1)],
                [
                    'order_id' => $order->id,
                    'seller_id' => $product->seller_id,
                    'status' => 'teslim_edildi',
                    'cargo_company' => 'Yurtiçi Kargo',
                    'tracking_number' => sprintf('TRK98765%03d', $orderIdx + 1),
                    'commission_amount' => number_format(($unitPrice * $quantity) * 0.10, 2, '.', ''),
                    'seller_amount' => number_format(($unitPrice * $quantity) * 0.90, 2, '.', ''),
                ]
            );

            $orderItem = OrderItem::firstOrCreate(
                [
                    'sub_order_id' => $subOrder->id,
                    'variant_id' => $variant->id,
                ],
                [
                    'product_name' => $product->name,
                    'price' => $variant->active_price,
                    'quantity' => $quantity,
                ]
            );

            Review::firstOrCreate(
                ['order_item_id' => $orderItem->id],
                [
                    'user_id' => $customer->id,
                    'product_id' => $product->id,
                    'rating' => ($orderIdx % 3 === 0) ? 4 : 5,
                    'comment' => $reviewComments[$orderIdx % count($reviewComments)],
                    'is_approved' => true,
                ]
            );
        }

        // ==========================================
        // 8. KUPONLAR & KAMPANYA BANNERLARI
        // ==========================================
        Coupon::firstOrCreate(
            ['code' => 'HOSGELDIN100'],
            [
                'type' => 'tutar',
                'value' => 100.00,
                'min_total' => 500.00,
                'usage_limit' => 1000,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addMonths(3),
            ]
        );

        Coupon::firstOrCreate(
            ['code' => 'BAHAR20'],
            [
                'type' => 'yuzde',
                'value' => 20.00,
                'min_total' => 250.00,
                'usage_limit' => 500,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addMonths(1),
            ]
        );

        Coupon::firstOrCreate(
            ['code' => 'BITMIS50'],
            [
                'type' => 'tutar',
                'value' => 50.00,
                'min_total' => 100.00,
                'usage_limit' => 100,
                'starts_at' => now()->subMonths(2),
                'ends_at' => now()->subDays(5),
            ]
        );

        Coupon::firstOrCreate(
            ['code' => 'LIMITDOLU'],
            [
                'type' => 'yuzde',
                'value' => 15.00,
                'min_total' => 200.00,
                'usage_limit' => 10,
                'used_count' => 10,
                'starts_at' => now()->subDays(10),
                'ends_at' => now()->addMonths(1),
            ]
        );

        Banner::updateOrCreate(
            ['title' => 'Büyük Bahar İndirimi Başladı!'],
            [
                'image' => 'images/banners/spring-fashion.svg',
                'url' => '/kategori/giyim-moda',
                'sort' => 1,
                'is_active' => true,
            ]
        );

        Banner::updateOrCreate(
            ['title' => 'En Yeni Teknoloji Ürünlerinde Süper Fırsatlar'],
            [
                'image' => 'images/banners/tech-week.svg',
                'url' => '/kategori/elektronik',
                'sort' => 2,
                'is_active' => true,
            ]
        );

        Banner::updateOrCreate(
            ['title' => 'Ev & Yaşam Koleksiyonunda Bahar Yeniliği'],
            [
                'image' => 'images/banners/home-living.svg',
                'url' => '/kategori/ev-yasam',
                'sort' => 3,
                'is_active' => true,
            ]
        );

        $this->command?->info('🎉 TEBRİKLER! Hafta 1-4 tüm örnek veriler, görseller, çok satanlar ve yorumlar hazırlandı.');
    }
}
