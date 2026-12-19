<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CartManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_update_quantity_and_remove_item_from_cart(): void
    {
        $customer = $this->createCustomer();
        $seller = $this->createSeller('magaza-a');
        $product = $this->createProduct($seller, 'urun-a', '150.00', stock: 10);
        $variant = $product->variants()->firstOrFail();

        $cart = Cart::query()->create(['user_id' => $customer->id]);
        $item = $cart->items()->create(['variant_id' => $variant->id, 'quantity' => 1]);

        $this->actingAs($customer)
            ->patch(route('cart.items.update', $item), ['quantity' => 3])
            ->assertRedirect(route('cart.show'));

        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 3]);

        $this->actingAs($customer)
            ->delete(route('cart.items.destroy', $item))
            ->assertRedirect(route('cart.show'));

        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_updating_cart_quantity_above_stock_is_rejected(): void
    {
        $customer = $this->createCustomer();
        $seller = $this->createSeller('magaza-a');
        $product = $this->createProduct($seller, 'urun-stok', '100.00', stock: 4);
        $variant = $product->variants()->firstOrFail();

        $cart = Cart::query()->create(['user_id' => $customer->id]);
        $item = $cart->items()->create(['variant_id' => $variant->id, 'quantity' => 2]);

        $this->actingAs($customer)
            ->from(route('cart.show'))
            ->patch(route('cart.items.update', $item), ['quantity' => 5])
            ->assertRedirect(route('cart.show'))
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 2]);
    }

    public function test_cart_page_groups_items_by_seller_and_calculates_per_seller_shipping(): void
    {
        $customer = $this->createCustomer();
        $sellerA = $this->createSeller('magaza-ucuz');
        $sellerB = $this->createSeller('magaza-ucretsiz');

        $productA = $this->createProduct($sellerA, 'urun-a', '120.00', stock: 10);
        $productB = $this->createProduct($sellerB, 'urun-b', '350.00', stock: 10);

        $cart = Cart::query()->create(['user_id' => $customer->id]);
        $cart->items()->create(['variant_id' => $productA->variants()->firstOrFail()->id, 'quantity' => 1]);
        $cart->items()->create(['variant_id' => $productB->variants()->firstOrFail()->id, 'quantity' => 1]);

        $this->actingAs($customer)
            ->get(route('cart.show'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Storefront/Cart/Show')
                ->has('sellerGroups', 2)
                ->where('sellerGroups.0.shippingCost', '49.90')
                ->where('sellerGroups.1.shippingCost', '0.00')
                ->where('summary.subtotal', '470.00')
                ->where('summary.shippingTotal', '49.90')
                ->where('summary.grandTotal', '519.90'));
    }

    public function test_guest_session_cart_merges_into_user_cart_on_login_and_caps_at_stock(): void
    {
        $customer = $this->createCustomer('merge@example.test', 'password123');
        $seller = $this->createSeller('magaza-merge');
        $sharedProduct = $this->createProduct($seller, 'shared-item', '100.00', stock: 5);
        $guestOnlyProduct = $this->createProduct($seller, 'guest-item', '200.00', stock: 3);

        $sharedVariant = $sharedProduct->variants()->firstOrFail();
        $guestVariant = $guestOnlyProduct->variants()->firstOrFail();

        $userCart = Cart::query()->create(['user_id' => $customer->id]);
        $userCart->items()->create(['variant_id' => $sharedVariant->id, 'quantity' => 3]);

        // Misafir oturumunda iki farklı ürün sepete eklenir (3 + 4 = 7 -> stok 5 olduğu için 5'e sabitlenmeli)
        $this->startSession();
        $guestSessionId = session()->getId();
        $guestCart = Cart::query()->create(['session_id' => $guestSessionId]);
        $guestCart->items()->create(['variant_id' => $sharedVariant->id, 'quantity' => 4]);
        $guestCart->items()->create(['variant_id' => $guestVariant->id, 'quantity' => 2]);

        $this->withSession(['guest_cart_id' => $guestCart->id])
            ->post('/login', [
                'email' => 'merge@example.test',
                'password' => 'password123',
            ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseMissing('carts', ['user_id' => null]);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $userCart->id,
            'variant_id' => $sharedVariant->id,
            'quantity' => 5,
        ]);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $userCart->id,
            'variant_id' => $guestVariant->id,
            'quantity' => 2,
        ]);
    }

    public function test_expired_coupon_returns_turkish_validation_error_message(): void
    {
        $customer = $this->createCustomer();
        $seller = $this->createSeller('magaza-kupon');
        $product = $this->createProduct($seller, 'urun-kupon', '400.00', stock: 5);

        $cart = Cart::query()->create(['user_id' => $customer->id]);
        $cart->items()->create(['variant_id' => $product->variants()->firstOrFail()->id, 'quantity' => 1]);

        Coupon::query()->create([
            'code' => 'ESKIKUPON',
            'type' => 'tutar',
            'value' => '50.00',
            'min_total' => '100.00',
            'starts_at' => now()->subMonths(2),
            'ends_at' => now()->subDay(),
            'usage_limit' => 100,
        ]);

        $this->actingAs($customer)
            ->from(route('cart.show'))
            ->post(route('cart.coupon.store'), ['code' => 'eskikupon'])
            ->assertRedirect(route('cart.show'))
            ->assertSessionHasErrors([
                'code' => 'Bu kuponun kullanım süresi dolmuştur.',
            ]);

        $this->assertNull($cart->fresh()->coupon_id);
    }

    public function test_valid_coupon_applies_discount_and_can_be_removed(): void
    {
        $customer = $this->createCustomer();
        $seller = $this->createSeller('magaza-indirim');
        $product = $this->createProduct($seller, 'urun-indirim', '500.00', stock: 5);

        $cart = Cart::query()->create(['user_id' => $customer->id]);
        $cart->items()->create(['variant_id' => $product->variants()->firstOrFail()->id, 'quantity' => 1]);

        $coupon = Coupon::query()->create([
            'code' => 'BAHAR20',
            'type' => 'yuzde',
            'value' => '20.00',
            'min_total' => '250.00',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(10),
            'usage_limit' => 50,
            'used_count' => 0,
        ]);

        $this->actingAs($customer)
            ->post(route('cart.coupon.store'), ['code' => 'bahar20'])
            ->assertRedirect(route('cart.show'));

        $this->assertSame($coupon->id, $cart->fresh()->coupon_id);

        $this->actingAs($customer)
            ->get(route('cart.show'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('appliedCoupon.code', 'BAHAR20')
                ->where('summary.discountAmount', '100.00')
                ->where('summary.grandTotal', '400.00'));

        $this->actingAs($customer)
            ->delete(route('cart.coupon.destroy'))
            ->assertRedirect(route('cart.show'));

        $this->assertNull($cart->fresh()->coupon_id);
    }

    public function test_coupon_respects_minimum_total_and_usage_limit(): void
    {
        $customer = $this->createCustomer();
        $seller = $this->createSeller('magaza-limit');
        $product = $this->createProduct($seller, 'urun-limit', '200.00', stock: 5);

        $cart = Cart::query()->create(['user_id' => $customer->id]);
        $cart->items()->create(['variant_id' => $product->variants()->firstOrFail()->id, 'quantity' => 1]);

        Coupon::query()->create([
            'code' => 'MIN500',
            'type' => 'tutar',
            'value' => '100.00',
            'min_total' => '500.00',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(10),
        ]);

        Coupon::query()->create([
            'code' => 'DOLU10',
            'type' => 'tutar',
            'value' => '25.00',
            'min_total' => '100.00',
            'usage_limit' => 10,
            'used_count' => 10,
        ]);

        $this->actingAs($customer)
            ->from(route('cart.show'))
            ->post(route('cart.coupon.store'), ['code' => 'MIN500'])
            ->assertSessionHasErrors('code');

        $this->actingAs($customer)
            ->from(route('cart.show'))
            ->post(route('cart.coupon.store'), ['code' => 'DOLU10'])
            ->assertSessionHasErrors([
                'code' => 'Bu kuponun kullanım sınırı dolmuştur.',
            ]);
    }

    private function createCustomer(string $email = 'customer@example.test', string $password = 'password'): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'password' => bcrypt($password),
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
            'iban' => 'TR120006200000000000000001',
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
