<?php

namespace Tests\Feature;

use App\Enums\SubOrderStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturn;
use App\Models\Product;
use App\Models\Review;
use App\Models\Seller;
use App\Models\SubOrder;
use App\Models\User;
use App\Notifications\ReturnRequestDecisionNotification;
use App\Notifications\SubOrderStatusChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrderLifecycleReturnAndReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_can_advance_sub_order_with_cargo_tracking_and_customer_receives_email_and_database_notifications(): void
    {
        Notification::fake();

        $customer = $this->createCustomer('musteri-kargo@example.test');
        $seller = $this->createSeller('magaza-kargo');
        $product = $this->createProduct($seller, 'kargo-kulaklik', '600.00', stock: 10);
        [, $subOrder] = $this->createPaidSubOrder($customer, $seller, $product, SubOrderStatus::PendingApproval);

        // 1) Onay bekliyor -> Hazırlanıyor
        $this->actingAs($seller->user)
            ->patch(route('seller.orders.status', $subOrder), [
                'status' => SubOrderStatus::Preparing->value,
            ])
            ->assertRedirect();

        $this->assertSame('hazirlaniyor', $subOrder->fresh()->status);

        Notification::assertSentTo(
            $customer,
            SubOrderStatusChangedNotification::class,
            function (SubOrderStatusChangedNotification $notification, array $channels): bool {
                return in_array('database', $channels, true)
                    && in_array('mail', $channels, true)
                    && $notification->newStatus === SubOrderStatus::Preparing;
            },
        );

        // 2) Kargo firması ve takip numarası girilmeden Kargoya Verildi yapılamaz
        $this->actingAs($seller->user)
            ->from(route('seller.orders.index'))
            ->patch(route('seller.orders.status', $subOrder), [
                'status' => SubOrderStatus::Shipped->value,
                'cargo_company' => '',
                'tracking_number' => '',
            ])
            ->assertRedirect(route('seller.orders.index'))
            ->assertSessionHasErrors(['cargo_company', 'tracking_number']);

        $this->assertSame('hazirlaniyor', $subOrder->fresh()->status);

        // 3) Kargo firması ve takip numarası ile Kargoya Verildi
        $this->actingAs($seller->user)
            ->patch(route('seller.orders.status', $subOrder), [
                'status' => SubOrderStatus::Shipped->value,
                'cargo_company' => 'Yurtiçi Kargo',
                'tracking_number' => 'YK99887766',
            ])
            ->assertRedirect();

        $shipped = $subOrder->fresh();
        $this->assertSame('kargoya_verildi', $shipped->status);
        $this->assertSame('Yurtiçi Kargo', $shipped->cargo_company);
        $this->assertSame('YK99887766', $shipped->tracking_number);
        $this->assertNotNull($shipped->shipped_at);

        // 4) Kargoya verildi -> Teslim edildi
        $this->actingAs($seller->user)
            ->patch(route('seller.orders.status', $subOrder), [
                'status' => SubOrderStatus::Delivered->value,
            ])
            ->assertRedirect();

        $delivered = $subOrder->fresh();
        $this->assertSame('teslim_edildi', $delivered->status);
        $this->assertNotNull($delivered->delivered_at);

        Notification::assertSentToTimes($customer, SubOrderStatusChangedNotification::class, 3);
    }

    public function test_in_app_database_notifications_are_stored_and_can_be_marked_as_read(): void
    {
        Mail::fake();

        $customer = $this->createCustomer('bildirim@example.test');
        $seller = $this->createSeller('magaza-bildirim');
        $product = $this->createProduct($seller, 'bildirim-urun', '300.00', stock: 5);
        [, $subOrder] = $this->createPaidSubOrder($customer, $seller, $product, SubOrderStatus::PendingApproval);

        $this->actingAs($seller->user)
            ->patch(route('seller.orders.status', $subOrder), [
                'status' => SubOrderStatus::Preparing->value,
            ])
            ->assertRedirect();

        $this->assertSame(1, $customer->unreadNotifications()->count());

        $this->actingAs($customer)
            ->get(route('account.notifications.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account/Notifications')
                ->where('unreadNotificationCount', 1)
                ->has('notifications.data', 1));

        $this->actingAs($customer)
            ->post(route('account.notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, $customer->fresh()->unreadNotifications()->count());
    }

    public function test_invalid_sub_order_status_transitions_are_rejected(): void
    {
        Notification::fake();

        $customer = $this->createCustomer('gecersiz-gecis@example.test');
        $seller = $this->createSeller('magaza-gecis');
        $product = $this->createProduct($seller, 'gecis-urun', '450.00', stock: 5);

        // Kabul Kriteri: Geçersiz geçiş (ör. Teslim edildi -> Hazırlanıyor) engellenir
        [, $deliveredSubOrder] = $this->createPaidSubOrder($customer, $seller, $product, SubOrderStatus::Delivered);

        $this->actingAs($seller->user)
            ->from(route('seller.orders.index'))
            ->patch(route('seller.orders.status', $deliveredSubOrder), [
                'status' => SubOrderStatus::Preparing->value,
            ])
            ->assertRedirect(route('seller.orders.index'))
            ->assertSessionHasErrors('status');

        $this->assertSame('teslim_edildi', $deliveredSubOrder->fresh()->status);

        // Adım atlayarak Onay bekliyor -> Teslim edildi geçişi de engellenir
        [, $pendingSubOrder] = $this->createPaidSubOrder($customer, $seller, $product, SubOrderStatus::PendingApproval, 'SUB-2');

        $this->actingAs($seller->user)
            ->from(route('seller.orders.index'))
            ->patch(route('seller.orders.status', $pendingSubOrder), [
                'status' => SubOrderStatus::Delivered->value,
            ])
            ->assertRedirect(route('seller.orders.index'))
            ->assertSessionHasErrors('status');

        $this->assertSame('onay_bekliyor', $pendingSubOrder->fresh()->status);
        Notification::assertNothingSent();
    }

    public function test_seller_cannot_access_or_update_another_sellers_sub_order(): void
    {
        $customer = $this->createCustomer('musteri-izole@example.test');
        $sellerA = $this->createSeller('satici-a');
        $sellerB = $this->createSeller('satici-b');
        $productB = $this->createProduct($sellerB, 'satici-b-urunu', '500.00', stock: 5);
        [, $subOrderB] = $this->createPaidSubOrder($customer, $sellerB, $productB, SubOrderStatus::PendingApproval);

        $this->actingAs($sellerA->user)
            ->patch(route('seller.orders.status', $subOrderB), [
                'status' => SubOrderStatus::Preparing->value,
            ])
            ->assertForbidden();

        $this->assertSame('onay_bekliyor', $subOrderB->fresh()->status);
    }

    public function test_customer_can_request_return_within_14_days_and_seller_approval_restores_stock(): void
    {
        Notification::fake();

        $customer = $this->createCustomer('iade-musteri@example.test');
        $seller = $this->createSeller('magaza-iade');
        $product = $this->createProduct($seller, 'iade-ayakkabi', '750.00', stock: 3);
        $variant = $product->variants()->firstOrFail();

        [, $subOrder, $orderItem] = $this->createPaidSubOrder(
            customer: $customer,
            seller: $seller,
            product: $product,
            status: SubOrderStatus::Delivered,
            quantity: 2,
            deliveredAt: now()->subDays(5),
        );

        // Müşteri 14 gün içinde iade talebi açar (2 x 750.00 = 1500.00 TL)
        $this->actingAs($customer)
            ->post(route('account.returns.store', $orderItem), [
                'reason' => 'Ayakkabı kalıbı ayağıma küçük geldi, iade etmek istiyorum.',
            ])
            ->assertRedirect();

        $returnRequest = OrderReturn::query()->where('order_item_id', $orderItem->id)->firstOrFail();
        $this->assertSame('talep_edildi', $returnRequest->status);
        $this->assertSame('1500.00', (string) $returnRequest->refund_amount);

        // Satıcı iadeyi onaylar -> Stok 3'ten 5'e çıkar, alt sipariş durumu 'iade' olur ve bildirim gider
        $this->actingAs($seller->user)
            ->patch(route('seller.returns.decide', $returnRequest), [
                'status' => 'onaylandi',
                'seller_note' => 'İade paketiniz teslim alındı ve ücret iadeniz onaylandı.',
            ])
            ->assertRedirect();

        $this->assertSame('onaylandi', $returnRequest->fresh()->status);
        $this->assertSame('iade', $subOrder->fresh()->status);
        $this->assertSame(5, $variant->fresh()->stock);

        Notification::assertSentTo(
            $customer,
            ReturnRequestDecisionNotification::class,
            fn (ReturnRequestDecisionNotification $n, array $channels): bool => in_array('database', $channels, true)
                && in_array('mail', $channels, true),
        );
    }

    public function test_return_request_is_rejected_after_14_days_or_when_not_delivered(): void
    {
        $customer = $this->createCustomer('iade-suresi@example.test');
        $seller = $this->createSeller('magaza-sure');
        $product = $this->createProduct($seller, 'sureli-urun', '400.00', stock: 5);

        // 1) Henüz teslim edilmemiş (Kargoya Verildi) ürün için iade açılamaz
        [, , $shippedItem] = $this->createPaidSubOrder(
            customer: $customer,
            seller: $seller,
            product: $product,
            status: SubOrderStatus::Shipped,
            suffix: 'SHIPPED',
        );

        $this->actingAs($customer)
            ->from('/hesabim/siparisler')
            ->post(route('account.returns.store', $shippedItem), [
                'reason' => 'Henüz elime ulaşmadı ama şimdiden iade açmak istiyorum.',
            ])
            ->assertSessionHasErrors('reason');

        // 2) Teslim üzerinden 15 gün geçmiş ürün için 14 gün kuralı nedeniyle iade açılamaz
        [$expiredOrder, , $expiredItem] = $this->createPaidSubOrder(
            customer: $customer,
            seller: $seller,
            product: $product,
            status: SubOrderStatus::Delivered,
            suffix: 'EXPIRED',
            deliveredAt: now()->subDays(15),
        );

        $this->actingAs($customer)
            ->from(route('account.orders.show', ['order' => $expiredOrder->order_number]))
            ->post(route('account.returns.store', $expiredItem), [
                'reason' => 'Teslim alalı 15 gün oldu, yine de iade etmek istiyorum.',
            ])
            ->assertRedirect(route('account.orders.show', ['order' => $expiredOrder->order_number]))
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseCount('returns', 0);

        $this->actingAs($customer)
            ->get(route('account.orders.show', ['order' => $expiredOrder->order_number]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.subOrders.0.items.0.canRequestReturn', false)
                ->where('order.subOrders.0.items.0.returnWindowExpired', true));
    }

    public function test_non_buyer_and_undelivered_buyer_cannot_see_review_form_or_submit_review(): void
    {
        $seller = $this->createSeller('magaza-yorum');
        $product = $this->createProduct($seller, 'yorum-monitor', '3200.00', stock: 8);

        $nonBuyer = $this->createCustomer('hic-almadi@example.test');
        $undeliveredBuyer = $this->createCustomer('kargoda-bekleyen@example.test');

        $this->createPaidSubOrder(
            customer: $undeliveredBuyer,
            seller: $seller,
            product: $product,
            status: SubOrderStatus::Shipped,
        );

        // 1) Ziyaretçi yorum formunu göremez (canReview = false)
        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Storefront/Products/Show')
                ->where('canReview', false));

        // 2) Kabul Kriteri: Ürünü satın almamış müşteri yorum formunu göremez ve POST atarsa 403 alır
        $this->actingAs($nonBuyer)
            ->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Storefront/Products/Show')
                ->where('canReview', false)
                ->has('eligibleOrderItems', 0));

        $this->actingAs($nonBuyer)
            ->post(route('products.reviews.store', $product->slug), [
                'rating' => 5,
                'comment' => 'Satın almadan yorum göndermeyi deniyorum.',
            ])
            ->assertForbidden();

        // 3) Ürünü satın almış ama henüz teslim almamış (Kargoya Verildi) müşteri de yorum formunu göremez ve 403 alır
        $this->actingAs($undeliveredBuyer)
            ->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canReview', false));

        $this->actingAs($undeliveredBuyer)
            ->post(route('products.reviews.store', $product->slug), [
                'rating' => 4,
                'comment' => 'Ürün henüz kargoda ama yorum yazmaya çalışıyorum.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_delivered_buyer_can_submit_review_and_it_appears_in_average_rating_only_after_admin_approval(): void
    {
        $seller = $this->createSeller('magaza-onay');
        $product = $this->createProduct($seller, 'onayli-klavye', '1250.00', stock: 6);
        $buyer = $this->createCustomer('teslim-alan@example.test');
        $admin = $this->createAdmin();

        [, , $orderItem] = $this->createPaidSubOrder(
            customer: $buyer,
            seller: $seller,
            product: $product,
            status: SubOrderStatus::Delivered,
        );

        // Teslim almış alıcı yorum formunu görür (canReview = true)
        $this->actingAs($buyer)
            ->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canReview', true)
                ->has('eligibleOrderItems', 1));

        // Yorum ve 5 yıldız gönderir -> is_approved = false olarak kaydedilir
        $this->actingAs($buyer)
            ->post(route('products.reviews.store', $product->slug), [
                'order_item_id' => $orderItem->id,
                'rating' => 5,
                'comment' => 'Tuş hissiyatı ve malzeme kalitesi gerçekten mükemmel.',
            ])
            ->assertRedirect();

        $review = Review::query()->firstOrFail();
        $this->assertFalse($review->is_approved);

        // Admin onayından ÖNCE vitrinde görünmez ve ortalama puan 0 kalır
        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('product.reviewCount', 0)
                ->where('product.averageRating', 0)
                ->has('product.reviews', 0));

        // Müşteri yorum onay yetkisine sahip değildir (403)
        $this->actingAs($buyer)
            ->patch(route('admin.reviews.approve', $review))
            ->assertForbidden();

        // Admin yorumu onaylar -> ürün sayfasında görünür ve ortalama puan güncellenir
        $this->actingAs($admin)
            ->patch(route('admin.reviews.approve', $review))
            ->assertRedirect();

        $this->assertTrue($review->fresh()->is_approved);

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('product.reviewCount', 1)
                ->where('product.averageRating', 5)
                ->has('product.reviews', 1)
                ->where('product.reviews.0.comment', 'Tuş hissiyatı ve malzeme kalitesi gerçekten mükemmel.'));
    }

    /**
     * @return array{0: Order, 1: SubOrder, 2: OrderItem}
     */
    private function createPaidSubOrder(
        User $customer,
        Seller $seller,
        Product $product,
        SubOrderStatus $status,
        string $suffix = 'SUB-1',
        int $quantity = 1,
        mixed $deliveredAt = null,
    ): array {
        $variant = $product->variants()->firstOrFail();
        $lineTotal = number_format(((float) $variant->price) * $quantity, 2, '.', '');

        $order = Order::query()->create([
            'user_id' => $customer->id,
            'order_number' => 'ORD-W7-'.$suffix.'-'.uniqid(),
            'address' => [
                'title' => 'Ev',
                'city' => 'İstanbul',
                'district' => 'Kadıköy',
                'full_address' => 'Moda Cad. No:10',
            ],
            'subtotal' => $lineTotal,
            'discount' => '0.00',
            'shipping' => '0.00',
            'total' => $lineTotal,
            'payment_status' => 'odendi',
        ]);

        $subOrder = SubOrder::query()->create([
            'order_id' => $order->id,
            'seller_id' => $seller->id,
            'sub_order_number' => $order->order_number.'-S1',
            'status' => $status->value,
            'subtotal' => $lineTotal,
            'shipping_cost' => '0.00',
            'commission_amount' => '10.00',
            'seller_amount' => $lineTotal,
            'shipped_at' => in_array($status, [SubOrderStatus::Shipped, SubOrderStatus::Delivered], true)
                ? ($deliveredAt ? $deliveredAt->copy()->subDay() : now()->subDay())
                : null,
            'delivered_at' => $status === SubOrderStatus::Delivered
                ? ($deliveredAt ?? now())
                : null,
        ]);

        $orderItem = OrderItem::query()->create([
            'sub_order_id' => $subOrder->id,
            'variant_id' => $variant->id,
            'product_name' => $product->name,
            'price' => $variant->price,
            'quantity' => $quantity,
        ]);

        return [$order, $subOrder, $orderItem];
    }

    private function createCustomer(string $email): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'phone' => '05551112233',
            'email_verified_at' => now(),
        ]);
        $user->assignRole(Role::findOrCreate('customer', 'web'));

        return $user;
    }

    private function createAdmin(): User
    {
        $user = User::factory()->create([
            'email' => 'admin-w7@example.test',
            'email_verified_at' => now(),
        ]);
        $user->assignRole(Role::findOrCreate('admin', 'web'));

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
            'iban' => 'TR120006200000000000000099',
            'status' => Seller::STATUS_APPROVED,
        ]);
    }

    private function createProduct(Seller $seller, string $slug, string $price, int $stock): Product
    {
        $category = Category::query()->firstOrCreate(
            ['slug' => 'elektronik'],
            ['name' => 'Elektronik', 'sort' => 1],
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
