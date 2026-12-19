<?php

namespace Tests\Feature;

use App\Actions\Checkout\CompleteCheckoutOrderAction;
use App\Actions\Orders\CalculateCommissionAction;
use App\Mail\SellerApplicationApprovedMail;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\SubOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPanelAndReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_total_revenue_matches_database_paid_orders_sum_exactly(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createCustomer('rapor-musteri@example.test');
        $seller = $this->createSeller('rapor-magaza');
        $product = $this->createProduct($seller, 'cok-satan-telefon', '1249.90', categorySlug: 'elektronik', commissionRate: '8.00');

        // 3 ödenmiş sipariş: 1249.90 + 580.50 + 319.60 = 2150.00 TL
        $this->createOrderWithSubOrder($customer, $seller, $product, '1249.90', '99.99', '1149.91', 'odendi', now());
        $this->createOrderWithSubOrder($customer, $seller, $product, '580.50', '46.44', '534.06', 'odendi', now()->subDays(3));
        $this->createOrderWithSubOrder($customer, $seller, $product, '319.60', '25.57', '294.03', 'odendi', now()->subDays(10));

        // Ödenmemiş / başarısız siparişler ciroya dahil edilmemelidir
        $this->createOrderWithSubOrder($customer, $seller, $product, '999.00', '0.00', '0.00', 'bekliyor', now());
        $this->createOrderWithSubOrder($customer, $seller, $product, '450.00', '0.00', '0.00', 'basarisiz', now());

        // Veritabanındaki ödenmiş siparişlerin kuruş-tam toplamı
        $money = new CalculateCommissionAction;
        $dbPaidCents = 0;
        foreach (Order::query()->where('payment_status', 'odendi')->pluck('total') as $total) {
            $dbPaidCents += $money->amountToCents((string) $total);
        }
        $expectedDbPaidTotal = $money->formatCents($dbPaidCents);
        $this->assertSame('2150.00', $expectedDbPaidTotal);

        // Kabul Kriteri 1: Admin panelindeki toplam ciro ile veritabanındaki ödenmiş siparişlerin toplamı birebir tutar
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('stats.totalRevenue', $expectedDbPaidTotal)
                ->where('stats.todayRevenue', '1249.90')
                ->where('stats.totalCommission', '172.00')
                ->where('stats.paidOrdersCount', 3)
                ->has('last30DaysSales', 30)
                ->has('topProducts', 1)
                ->where('topProducts.0.productSlug', 'cok-satan-telefon'));

        $this->actingAs($admin)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Orders/Index')
                ->where('paidOrdersRevenue', $expectedDbPaidTotal));
    }

    public function test_checkout_records_category_based_commission_on_each_sub_order(): void
    {
        Mail::fake();

        $customer = $this->createCustomer('komisyon-alici@example.test');
        $address = Address::query()->create([
            'user_id' => $customer->id,
            'title' => 'Ev',
            'city' => 'İstanbul',
            'district' => 'Kadıköy',
            'full_address' => 'Moda Cad. No:5',
            'is_default' => true,
        ]);

        // Satıcının kendi varsayılan oranı %10 olsa bile kategori bazlı oranlar (%8 Elektronik, %15 Giyim) kullanılmalıdır
        $seller = $this->createSeller('karma-magaza');
        $electronicsProduct = $this->createProduct($seller, 'kulaklik-pro', '1000.00', 'elektronik', '8.00');
        $clothingProduct = $this->createProduct($seller, 'keten-ceket', '400.00', 'giyim', '15.00');

        $cart = Cart::query()->create(['user_id' => $customer->id]);
        $cart->items()->create(['variant_id' => $electronicsProduct->variants()->firstOrFail()->id, 'quantity' => 1]);
        $cart->items()->create(['variant_id' => $clothingProduct->variants()->firstOrFail()->id, 'quantity' => 1]);

        /** @var CompleteCheckoutOrderAction $checkout */
        $checkout = app(CompleteCheckoutOrderAction::class);
        $order = $checkout->handle(
            user: $customer,
            idempotencyKey: 'idem-w8-category-commission',
            frozenAddress: [
                'title' => $address->title,
                'city' => $address->city,
                'district' => $address->district,
                'full_address' => $address->full_address,
            ],
            transactionId: 'IYZ-W8-COMM-01',
        )['order'];

        $subOrder = $order->subOrders()->firstOrFail();

        // 1000 * %8 = 80.00 TL + 400 * %15 = 60.00 TL => Toplam Komisyon: 140.00 TL, Satıcı Net: 1260.00 TL
        $this->assertSame('1400.00', (string) $subOrder->subtotal);
        $this->assertSame('140.00', (string) $subOrder->commission_amount);
        $this->assertSame('1260.00', (string) $subOrder->seller_amount);
    }

    public function test_approving_seller_application_sends_approval_email_to_seller(): void
    {
        Mail::fake();

        $admin = $this->createAdmin();
        $applicant = $this->createCustomer('yeni-satici@example.test');
        $application = Seller::query()->create([
            'user_id' => $applicant->id,
            'store_name' => 'Anadolu Tasarım Atölyesi',
            'slug' => 'anadolu-tasarim-atolyesi',
            'tax_number' => '9876543210',
            'iban' => 'TR470000000000000000000000',
            'status' => Seller::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.seller-applications.approve', $application), ['from_sellers' => true])
            ->assertRedirect(route('admin.sellers.index'));

        $this->assertSame(Seller::STATUS_APPROVED, $application->fresh()->status);

        Mail::assertQueued(SellerApplicationApprovedMail::class, function (SellerApplicationApprovedMail $mail) use ($applicant): bool {
            return $mail->hasTo($applicant->email);
        });
    }

    public function test_seller_dashboard_displays_own_revenue_commission_net_earnings_and_monthly_payouts(): void
    {
        $customer = $this->createCustomer('hakedis-musteri@example.test');
        $seller = $this->createSeller('hakedis-magaza');
        $otherSeller = $this->createSeller('diger-magaza');

        $product = $this->createProduct($seller, 'hakedis-urun', '1000.00', 'elektronik', '8.00');
        $otherProduct = $this->createProduct($otherSeller, 'diger-urun', '2000.00', 'giyim', '15.00');

        // Satıcının aktif ödenmiş alt siparişi: Brüt 1000.00, Komisyon 80.00, Net 920.00
        $this->createOrderWithSubOrder($customer, $seller, $product, '1000.00', '80.00', '920.00', 'odendi', now());

        // İptal edilmiş alt sipariş hakedişe dahil edilmez
        [, $cancelledSub] = $this->createOrderWithSubOrder($customer, $seller, $product, '500.00', '40.00', '460.00', 'odendi', now());
        $cancelledSub->update(['status' => 'iptal']);

        // Başka satıcının satışı bu satıcının ciro ve hakedişine karışmaz
        $this->createOrderWithSubOrder($customer, $otherSeller, $otherProduct, '2000.00', '300.00', '1700.00', 'odendi', now());

        $expectedPeriod = now()->format('Y-m');

        $this->actingAs($seller->user)
            ->get(route('seller.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Seller/Dashboard')
                ->where('financials.grossRevenue', '1000.00')
                ->where('financials.commissionTotal', '80.00')
                ->where('financials.netEarnings', '920.00')
                ->has('monthlyPayouts', 1)
                ->where('monthlyPayouts.0.period', $expectedPeriod)
                ->where('monthlyPayouts.0.gross', '1000.00')
                ->where('monthlyPayouts.0.commission', '80.00')
                ->where('monthlyPayouts.0.net', '920.00'));
    }

    public function test_admin_can_export_orders_as_excel_compatible_csv(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createCustomer('csv-musteri@example.test');
        $seller = $this->createSeller('csv-magaza');
        $product = $this->createProduct($seller, 'csv-laptop', '1850.00', 'elektronik', '8.00');

        [$order] = $this->createOrderWithSubOrder($customer, $seller, $product, '1850.00', '148.00', '1702.00', 'odendi', now());

        $response = $this->actingAs($admin)->get(route('admin.orders.export'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

        $csvContent = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString('Sipariş No', $csvContent);
        $this->assertStringContainsString($order->order_number, $csvContent);
        $this->assertStringContainsString('1850.00', $csvContent);
        $this->assertStringContainsString('148.00', $csvContent);
    }

    public function test_admin_can_manage_all_platform_modules_and_non_admin_is_forbidden(): void
    {
        $admin = $this->createAdmin();
        $customer = $this->createCustomer('yetkisiz@example.test');
        $seller = $this->createSeller('modul-magaza');
        $product = $this->createProduct($seller, 'modul-urun', '300.00', 'elektronik', '8.00');

        // Müşteri admin modüllerine erişemez (403)
        $this->actingAs($customer)->get(route('admin.orders.export'))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.coupons.store'), [])->assertForbidden();

        // Admin Marka ekler
        $this->actingAs($admin)
            ->post(route('admin.brands.store'), ['name' => 'Dyson'])
            ->assertRedirect();
        $this->assertDatabaseHas('brands', ['name' => 'Dyson', 'slug' => 'dyson']);

        // Admin Kupon ekler
        $this->actingAs($admin)
            ->post(route('admin.coupons.store'), [
                'code' => 'KARNE25',
                'type' => 'yuzde',
                'value' => '25',
                'min_total' => '500',
                'usage_limit' => 50,
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('coupons', ['code' => 'KARNE25', 'type' => 'yuzde']);

        // Admin Banner ekler
        $this->actingAs($admin)
            ->post(route('admin.banners.store'), [
                'title' => 'Yıl Sonu Teknoloji Festivali',
                'image' => 'images/banners/tech-week.svg',
                'url' => '/kategori/elektronik',
                'sort' => 1,
                'is_active' => true,
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('banners', ['title' => 'Yıl Sonu Teknoloji Festivali']);

        // Admin Ürün durumunu pasife alır
        $this->actingAs($admin)
            ->patch(route('admin.products.status', $product), ['status' => 'pasif'])
            ->assertRedirect();
        $this->assertSame('pasif', $product->fresh()->status);

        // Admin Kullanıcılar, Satıcılar, Ürünler, Markalar, Kuponlar ve Banner sayfalarını görüntüler
        foreach (['admin.users.index', 'admin.sellers.index', 'admin.products.index', 'admin.brands.index', 'admin.coupons.index', 'admin.banners.index'] as $routeName) {
            $this->actingAs($admin)->get(route($routeName))->assertOk();
        }
    }

    /**
     * @return array{0: Order, 1: SubOrder}
     */
    private function createOrderWithSubOrder(
        User $customer,
        Seller $seller,
        Product $product,
        string $total,
        string $commission,
        string $sellerNet,
        string $paymentStatus,
        mixed $createdAt,
    ): array {
        $order = Order::query()->create([
            'user_id' => $customer->id,
            'order_number' => 'ORD-W8-'.strtoupper(uniqid()),
            'address' => ['title' => 'Ev', 'city' => 'İstanbul', 'district' => 'Kadıköy', 'full_address' => 'Test Mah. No:1'],
            'subtotal' => $total,
            'discount' => '0.00',
            'shipping' => '0.00',
            'total' => $total,
            'payment_status' => $paymentStatus,
        ]);
        $order->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();

        $subOrder = SubOrder::query()->create([
            'order_id' => $order->id,
            'seller_id' => $seller->id,
            'sub_order_number' => $order->order_number.'-S1',
            'status' => 'teslim_edildi',
            'subtotal' => $total,
            'shipping_cost' => '0.00',
            'commission_amount' => $commission,
            'seller_amount' => $sellerNet,
            'delivered_at' => $createdAt,
        ]);
        $subOrder->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();

        OrderItem::query()->create([
            'sub_order_id' => $subOrder->id,
            'variant_id' => $product->variants()->firstOrFail()->id,
            'product_name' => $product->name,
            'price' => $total,
            'quantity' => 1,
        ]);

        return [$order, $subOrder];
    }

    private function createAdmin(): User
    {
        $user = User::factory()->create([
            'email' => 'admin-w8@example.test',
            'email_verified_at' => now(),
        ]);
        $user->assignRole(Role::findOrCreate('admin', 'web'));

        return $user;
    }

    private function createCustomer(string $email): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'email_verified_at' => now(),
        ]);
        $user->assignRole(Role::findOrCreate('customer', 'web'));

        return $user;
    }

    private function createSeller(string $slug): Seller
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole(Role::findOrCreate('seller', 'web'));

        return Seller::query()->create([
            'user_id' => $user->id,
            'store_name' => ucwords(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'tax_number' => str_pad((string) $user->id, 10, '0', STR_PAD_LEFT),
            'iban' => 'TR120006200000000000000088',
            'commission_rate' => '10.00',
            'status' => Seller::STATUS_APPROVED,
        ]);
    }

    private function createProduct(
        Seller $seller,
        string $slug,
        string $price,
        string $categorySlug,
        string $commissionRate,
    ): Product {
        $category = Category::query()->firstOrCreate(
            ['slug' => $categorySlug],
            [
                'name' => ucfirst($categorySlug),
                'commission_rate' => $commissionRate,
                'sort' => 1,
            ],
        );

        $product = Product::query()->create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name' => 'Ürün '.$slug,
            'slug' => $slug,
            'status' => 'aktif',
        ]);

        $product->variants()->create([
            'sku' => strtoupper($slug).'-SKU',
            'price' => $price,
            'stock' => 15,
        ]);

        return $product;
    }
}
