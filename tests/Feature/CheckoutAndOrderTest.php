<?php

namespace Tests\Feature;

use App\Actions\Checkout\CompleteCheckoutOrderAction;
use App\Mail\OrderConfirmedMail;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CheckoutAndOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_multi_seller_cart_payment_creates_one_order_and_two_sub_orders(): void
    {
        Mail::fake();

        $customer = $this->createCustomer('alici@example.test');
        $address = $this->createAddress($customer);

        $sellerA = $this->createSeller('magaza-alfa', commissionRate: '10.00');
        $sellerB = $this->createSeller('magaza-beta', commissionRate: '15.00');

        // Mağaza Alfa: 200 TL (300 TL altı -> 49.90 TL kargo, kategori komisyonu %10)
        $productA = $this->createProduct($sellerA, 'kablosuz-kulaklik', '200.00', stock: 5, categorySlug: 'aksesuar', categoryRate: '10.00');
        // Mağaza Beta: 2 x 400 TL = 800 TL (300 TL üstü -> 0.00 TL ücretsiz kargo, kategori komisyonu %15)
        $productB = $this->createProduct($sellerB, 'mekanik-klavye', '400.00', stock: 8, categorySlug: 'giyim', categoryRate: '15.00');

        $variantA = $productA->variants()->firstOrFail();
        $variantB = $productB->variants()->firstOrFail();

        $coupon = Coupon::query()->create([
            'code' => 'BAHAR10',
            'type' => 'yuzde',
            'value' => '10.00',
            'min_total' => '500.00',
            'usage_limit' => 10,
            'used_count' => 0,
            'expires_at' => now()->addDays(7),
        ]);

        $cart = Cart::query()->create([
            'user_id' => $customer->id,
            'coupon_id' => $coupon->id,
        ]);
        $cart->items()->create(['variant_id' => $variantA->id, 'quantity' => 1]);
        $cart->items()->create(['variant_id' => $variantB->id, 'quantity' => 2]);

        // 1) Ödeme sayfası kontrolü (Ara toplam: 1000.00, Kargo: 49.90, İndirim: 100.00, Genel Toplam: 949.90)
        $this->actingAs($customer)
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Storefront/Checkout/Show')
                ->has('sellerGroups', 2)
                ->where('summary.subtotal', '1000.00')
                ->where('summary.shippingTotal', '49.90')
                ->where('summary.discountAmount', '100.00')
                ->where('summary.grandTotal', '949.90'));

        // 2) Ödeme başlatma (3D Secure yönlendirmesi)
        $initResponse = $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $address->id,
            'idempotency_key' => 'idem-multi-seller-001',
            'card_holder_name' => 'Alıcı Müşteri',
            'card_number' => '5528 7900 0000 0008',
            'expire_month' => '12',
            'expire_year' => '2030',
            'cvc' => '123',
            'distance_sales_accepted' => true,
        ]);

        $initResponse->assertRedirect();
        $redirectLocation = (string) $initResponse->headers->get('Location');
        $this->assertStringContainsString('/odeme/3d-secure/', $redirectLocation);
        $token = basename($redirectLocation);

        // 3) 3D Secure ekranı açılır
        $this->actingAs($customer)
            ->get(route('checkout.threeds.show', ['token' => $token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Storefront/Checkout/ThreeDSecure')
                ->where('paymentSession.amount', '949.90'));

        // 4) iyzico 3D Secure callback onayı
        $callbackResponse = $this->post(route('checkout.callback'), [
            'token' => $token,
            'sms_code' => '284562',
            'action' => 'approve',
        ]);

        // Kabul Kriteri 1: 2 satıcılı sepet ödendiğinde 1 orders ve 2 sub_orders kaydı oluşur
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('sub_orders', 2);
        $this->assertDatabaseCount('order_items', 2);
        $this->assertDatabaseCount('payments', 1);

        $order = Order::query()->with(['subOrders.items', 'payments'])->firstOrFail();

        $callbackResponse->assertRedirect(route('account.orders.show', [
            'order' => $order->order_number,
            'basarili' => 1,
        ]));

        $this->assertSame('1000.00', (string) $order->subtotal);
        $this->assertSame('49.90', (string) $order->shipping);
        $this->assertSame('100.00', (string) $order->discount);
        $this->assertSame('949.90', (string) $order->total);
        $this->assertSame('odendi', $order->payment_status);
        $this->assertSame('BAHAR10', $order->coupon_code);

        $subOrderA = $order->subOrders->firstWhere('seller_id', $sellerA->id);
        $subOrderB = $order->subOrders->firstWhere('seller_id', $sellerB->id);

        $this->assertNotNull($subOrderA);
        $this->assertNotNull($subOrderB);
        $this->assertSame('onay_bekliyor', $subOrderA->status);
        $this->assertSame('200.00', (string) $subOrderA->subtotal);
        $this->assertSame('49.90', (string) $subOrderA->shipping_cost);
        $this->assertSame('20.00', (string) $subOrderA->commission_amount);
        $this->assertSame('180.00', (string) $subOrderA->seller_amount);

        $this->assertSame('onay_bekliyor', $subOrderB->status);
        $this->assertSame('800.00', (string) $subOrderB->subtotal);
        $this->assertSame('0.00', (string) $subOrderB->shipping_cost);
        $this->assertSame('120.00', (string) $subOrderB->commission_amount);
        $this->assertSame('680.00', (string) $subOrderB->seller_amount);

        // Stok düşümü, kupon kullanımı, sepetin boşaltılması ve ödeme kaydı doğrulaması
        $this->assertSame(4, $variantA->fresh()->stock);
        $this->assertSame(6, $variantB->fresh()->stock);
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertNull($cart->fresh()->coupon_id);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'provider' => 'iyzico',
            'amount' => '949.90',
            'status' => 'basarili',
        ]);

        // Sipariş onay e-postası kuyruğa (queue) atılmış olmalı
        Mail::assertQueued(OrderConfirmedMail::class, function (OrderConfirmedMail $mail) use ($customer, $order): bool {
            return $mail->hasTo($customer->email) && $mail->order->is($order);
        });
    }

    public function test_two_users_cannot_buy_the_last_single_stock_item(): void
    {
        Mail::fake();

        $seller = $this->createSeller('magaza-limitli');
        $lastStockProduct = $this->createProduct($seller, 'son-stok-konsol', '1500.00', stock: 1);
        $variant = $lastStockProduct->variants()->firstOrFail();

        $customerA = $this->createCustomer('musteri-a@example.test');
        $addressA = $this->createAddress($customerA);
        $cartA = Cart::query()->create(['user_id' => $customerA->id]);
        $cartA->items()->create(['variant_id' => $variant->id, 'quantity' => 1]);

        $customerB = $this->createCustomer('musteri-b@example.test');
        $addressB = $this->createAddress($customerB);
        $cartB = Cart::query()->create(['user_id' => $customerB->id]);
        $cartB->items()->create(['variant_id' => $variant->id, 'quantity' => 1]);

        // Her iki müşteri de stok 1 iken aynı anda 3D Secure adımını başlatır
        $initA = $this->actingAs($customerA)->post(route('checkout.store'), [
            'address_id' => $addressA->id,
            'idempotency_key' => 'idem-race-user-a',
            'card_holder_name' => 'Müşteri A',
            'card_number' => '5528790000000008',
            'expire_month' => '12',
            'expire_year' => '2030',
            'cvc' => '123',
            'distance_sales_accepted' => true,
        ]);
        $tokenA = basename((string) $initA->headers->get('Location'));

        $initB = $this->actingAs($customerB)->post(route('checkout.store'), [
            'address_id' => $addressB->id,
            'idempotency_key' => 'idem-race-user-b',
            'card_holder_name' => 'Müşteri B',
            'card_number' => '5528790000000008',
            'expire_month' => '12',
            'expire_year' => '2030',
            'cvc' => '123',
            'distance_sales_accepted' => true,
        ]);
        $tokenB = basename((string) $initB->headers->get('Location'));

        // Müşteri A ödemeyi milisaniye farkıyla önce tamamlar -> Stok 0'a düşer
        $callbackA = $this->post(route('checkout.callback'), [
            'token' => $tokenA,
            'sms_code' => '284562',
            'action' => 'approve',
        ]);
        $orderA = Order::query()->where('user_id', $customerA->id)->firstOrFail();
        $callbackA->assertRedirect(route('account.orders.show', [
            'order' => $orderA->order_number,
            'basarili' => 1,
        ]));

        // Müşteri B hemen ardından callback gönderir -> lockForUpdate() stok=0 yakalar ve işlemi reddeder
        $callbackB = $this->post(route('checkout.callback'), [
            'token' => $tokenB,
            'sms_code' => '284562',
            'action' => 'approve',
        ]);

        $this->assertStringContainsString('/odeme/hata', (string) $callbackB->headers->get('Location'));

        // Kabul Kriteri 2: Son 1 stoklu ürünü iki kişi alamaz; stok asla negatife düşmez
        $this->assertSame(0, $variant->fresh()->stock);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('sub_orders', 1);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseMissing('orders', ['user_id' => $customerB->id]);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cartB->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);
    }

    public function test_failed_payment_leaves_database_and_cart_completely_unchanged(): void
    {
        Mail::fake();

        $customer = $this->createCustomer('basarisiz@example.test');
        $address = $this->createAddress($customer);
        $seller = $this->createSeller('magaza-test');
        $product = $this->createProduct($seller, 'test-saat', '450.00', stock: 3);
        $variant = $product->variants()->firstOrFail();

        $coupon = Coupon::query()->create([
            'code' => 'INDIRIM50',
            'type' => 'tutar',
            'value' => '50.00',
            'min_total' => '200.00',
            'usage_limit' => 5,
            'used_count' => 1,
            'expires_at' => now()->addDays(5),
        ]);

        $cart = Cart::query()->create([
            'user_id' => $customer->id,
            'coupon_id' => $coupon->id,
        ]);
        $cart->items()->create(['variant_id' => $variant->id, 'quantity' => 2]);

        // iyzico yetersiz bakiye / ret test kartı: 5526080000000004
        $init = $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $address->id,
            'idempotency_key' => 'idem-declined-card-001',
            'card_holder_name' => 'Test Müşteri',
            'card_number' => '5526080000000004',
            'expire_month' => '12',
            'expire_year' => '2030',
            'cvc' => '123',
            'distance_sales_accepted' => true,
        ]);
        $token = basename((string) $init->headers->get('Location'));

        $callback = $this->post(route('checkout.callback'), [
            'token' => $token,
            'sms_code' => '284562',
            'action' => 'approve',
        ]);

        $this->assertStringContainsString('/odeme/hata', (string) $callback->headers->get('Location'));

        // Başarısız ödemede hiçbir kayıt değişmez
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('sub_orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(3, $variant->fresh()->stock);
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ]);
        $this->assertSame($coupon->id, $cart->fresh()->coupon_id);
        Mail::assertNothingQueued();
    }

    public function test_duplicate_submission_with_same_idempotency_key_does_not_create_two_orders(): void
    {
        Mail::fake();

        $customer = $this->createCustomer('idem@example.test');
        $address = $this->createAddress($customer);
        $seller = $this->createSeller('magaza-idem');
        $product = $this->createProduct($seller, 'idem-urun', '320.00', stock: 5);
        $variant = $product->variants()->firstOrFail();

        $cart = Cart::query()->create(['user_id' => $customer->id]);
        $cart->items()->create(['variant_id' => $variant->id, 'quantity' => 1]);

        $frozenAddress = [
            'title' => $address->title,
            'city' => $address->city,
            'district' => $address->district,
            'full_address' => $address->full_address,
            'recipient_name' => $customer->name,
            'recipient_phone' => $customer->phone,
        ];

        /** @var CompleteCheckoutOrderAction $action */
        $action = app(CompleteCheckoutOrderAction::class);

        $firstRun = $action->handle(
            user: $customer,
            idempotencyKey: 'idem-double-click-key-99',
            frozenAddress: $frozenAddress,
            transactionId: 'IYZ-TX-FIRST',
        );

        // Sepete tekrar ürün eklense bile aynı idempotency_key ikinci bir sipariş üretmemeli
        $cart->items()->create(['variant_id' => $variant->id, 'quantity' => 1]);

        $secondRun = $action->handle(
            user: $customer,
            idempotencyKey: 'idem-double-click-key-99',
            frozenAddress: $frozenAddress,
            transactionId: 'IYZ-TX-SECOND',
        );

        $this->assertFalse($firstRun['alreadyProcessed']);
        $this->assertTrue($secondRun['alreadyProcessed']);
        $this->assertTrue($firstRun['order']->is($secondRun['order']));
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(4, $variant->fresh()->stock);

        // HTTP form üzerinden de aynı idempotency_key gönderilirse mevcut siparişe yönlendirir
        $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'address_id' => $address->id,
                'idempotency_key' => 'idem-double-click-key-99',
                'card_holder_name' => 'Test Müşteri',
                'card_number' => '5528790000000008',
                'expire_month' => '12',
                'expire_year' => '2030',
                'cvc' => '123',
                'distance_sales_accepted' => true,
            ])
            ->assertRedirect(route('account.orders.show', [
                'order' => $firstRun['order']->order_number,
                'basarili' => 1,
            ]));

        $this->assertDatabaseCount('orders', 1);
    }

    public function test_checkout_requires_distance_sales_contract_acceptance(): void
    {
        $customer = $this->createCustomer('sozlesme@example.test');
        $address = $this->createAddress($customer);
        $seller = $this->createSeller('magaza-sozlesme');
        $product = $this->createProduct($seller, 'sozlesme-urun', '250.00', stock: 4);

        $cart = Cart::query()->create(['user_id' => $customer->id]);
        $cart->items()->create([
            'variant_id' => $product->variants()->firstOrFail()->id,
            'quantity' => 1,
        ]);

        $this->actingAs($customer)
            ->from(route('checkout.show'))
            ->post(route('checkout.store'), [
                'address_id' => $address->id,
                'idempotency_key' => 'idem-contract-check',
                'card_holder_name' => 'Test Müşteri',
                'card_number' => '5528790000000008',
                'expire_month' => '12',
                'expire_year' => '2030',
                'cvc' => '123',
                'distance_sales_accepted' => false,
            ])
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors('distance_sales_accepted');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_preserves_frozen_price_and_address_when_seller_or_user_updates_later(): void
    {
        Mail::fake();

        $customer = $this->createCustomer('snapshot@example.test');
        $address = $this->createAddress($customer);
        $seller = $this->createSeller('magaza-snapshot');
        $product = $this->createProduct($seller, 'akilli-bileklik', '350.00', stock: 5);
        $variant = $product->variants()->firstOrFail();

        $cart = Cart::query()->create(['user_id' => $customer->id]);
        $cart->items()->create(['variant_id' => $variant->id, 'quantity' => 1]);

        /** @var CompleteCheckoutOrderAction $action */
        $action = app(CompleteCheckoutOrderAction::class);
        $result = $action->handle(
            user: $customer,
            idempotencyKey: 'idem-snapshot-001',
            frozenAddress: [
                'title' => $address->title,
                'city' => $address->city,
                'district' => $address->district,
                'full_address' => $address->full_address,
            ],
            transactionId: 'IYZ-SNAPSHOT-1',
        );

        // Sipariş sonrasında satıcı ürün adını/fiyatını ve müşteri adresini değiştirir
        $product->update(['name' => 'Zamlı Yeni İsimli Bileklik']);
        $variant->update(['price' => '999.90']);
        $address->update([
            'city' => 'Ankara',
            'district' => 'Çankaya',
            'full_address' => 'Tamamen değiştirilmiş yeni adres',
        ]);

        $order = $result['order']->fresh(['subOrders.items']);
        $orderItem = $order->subOrders->firstOrFail()->items->firstOrFail();

        $this->assertSame('350.00', (string) $orderItem->price);
        $this->assertSame('Ürün akilli-bileklik', $orderItem->product_name);
        $this->assertSame('İstanbul', $order->address['city']);
        $this->assertSame('Kadıköy', $order->address['district']);
    }

    public function test_customer_can_view_own_orders_but_gets_403_for_another_users_order(): void
    {
        Mail::fake();

        $owner = $this->createCustomer('owner-order@example.test');
        $other = $this->createCustomer('other-order@example.test');
        $address = $this->createAddress($owner);
        $seller = $this->createSeller('magaza-policy');
        $product = $this->createProduct($seller, 'policy-urun', '400.00', stock: 3);

        $cart = Cart::query()->create(['user_id' => $owner->id]);
        $cart->items()->create([
            'variant_id' => $product->variants()->firstOrFail()->id,
            'quantity' => 1,
        ]);

        /** @var CompleteCheckoutOrderAction $action */
        $action = app(CompleteCheckoutOrderAction::class);
        $order = $action->handle(
            user: $owner,
            idempotencyKey: 'idem-policy-001',
            frozenAddress: [
                'title' => $address->title,
                'city' => $address->city,
                'district' => $address->district,
                'full_address' => $address->full_address,
            ],
            transactionId: 'IYZ-POLICY-1',
        )['order'];

        $this->actingAs($owner)
            ->get(route('account.orders.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account/Orders/Index')
                ->has('orders.data', 1));

        $this->actingAs($owner)
            ->get(route('account.orders.show', ['order' => $order->order_number]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account/Orders/Show')
                ->where('order.orderNumber', $order->order_number));

        $this->actingAs($other)
            ->get(route('account.orders.show', ['order' => $order->order_number]))
            ->assertForbidden();
    }

    private function createCustomer(string $email = 'customer@example.test'): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'phone' => '05551234567',
            'email_verified_at' => now(),
        ]);
        $user->assignRole(Role::findOrCreate('customer', 'web'));

        return $user;
    }

    private function createAddress(User $user): Address
    {
        return Address::query()->create([
            'user_id' => $user->id,
            'title' => 'Ev Adresim',
            'city' => 'İstanbul',
            'district' => 'Kadıköy',
            'full_address' => 'Caferağa Mah. Moda Cad. No:24 Daire:5',
            'is_default' => true,
        ]);
    }

    private function createSeller(string $slug, string $commissionRate = '12.00'): Seller
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole(Role::findOrCreate('seller', 'web'));

        return Seller::query()->create([
            'user_id' => $user->id,
            'store_name' => ucwords(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'tax_number' => str_pad((string) $user->id, 10, '0', STR_PAD_LEFT),
            'iban' => 'TR120006200000000000000001',
            'commission_rate' => $commissionRate,
            'status' => Seller::STATUS_APPROVED,
        ]);
    }

    private function createProduct(
        Seller $seller,
        string $slug,
        string $price,
        int $stock,
        string $categorySlug = 'elektronik',
        string $categoryRate = '10.00',
    ): Product {
        $category = Category::query()->firstOrCreate(
            ['slug' => $categorySlug],
            [
                'name' => ucfirst($categorySlug),
                'commission_rate' => $categoryRate,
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
            'stock' => $stock,
        ]);

        return $product;
    }
}
