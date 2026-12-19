<?php

namespace Tests\Feature\Api;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class V1RestApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('admin', 'web');
        Role::findOrCreate('seller', 'web');
        Role::findOrCreate('customer', 'web');
    }

    public function test_postman_end_to_end_flow_login_add_to_cart_and_fetch_orders(): void
    {
        $customer = User::factory()->create([
            'email' => 'api.musteri@pazaryeri.com',
            'password' => Hash::make('password123'),
        ]);
        $customer->assignRole('customer');

        [, $variant] = $this->createApprovedProductVariant('API Demo Kulaklık', 'api-demo-kulaklik', 10);

        $order = Order::query()->create([
            'user_id' => $customer->id,
            'order_number' => 'ORD-API-0001',
            'idempotency_key' => 'api-idem-1',
            'address' => ['city' => 'İstanbul', 'district' => 'Kadıköy'],
            'subtotal' => '450.00',
            'discount' => '0.00',
            'shipping' => '0.00',
            'total' => '450.00',
            'payment_status' => 'odendi',
        ]);

        // 1) Login & Bearer token al
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'api.musteri@pazaryeri.com',
            'password' => 'password123',
            'device_name' => 'Postman',
        ]);

        $loginResponse
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'api.musteri@pazaryeri.com');

        $token = (string) $loginResponse->json('data.token');
        $this->assertNotEmpty($token);

        // 2) Token ile /me kontrolü
        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'api.musteri@pazaryeri.com');

        // 3) Token ile sepete ürün ekle ve sepeti çek
        $this->withToken($token)
            ->postJson('/api/v1/cart/items', [
                'variant_id' => $variant->id,
                'quantity' => 2,
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.cartCount', 2);

        $this->withToken($token)
            ->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.cartCount', 2);

        // 4) Token ile sipariş listesini ve tekil siparişi çek
        $this->withToken($token)
            ->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.order_number', $order->order_number);

        $this->withToken($token)
            ->getJson('/api/v1/orders/'.$order->order_number)
            ->assertOk()
            ->assertJsonPath('data.order_number', $order->order_number);

        // 5) Logout sonrası aynı token reddedilmeli (401)
        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        // Yeni istekte guard state'i temizleyerek token iptalini doğrula
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/orders')
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_products_categories_and_openapi_docs_endpoints(): void
    {
        [$product] = $this->createApprovedProductVariant('Kablosuz Mekanik Klavye', 'kablosuz-mekanik-klavye', 5);

        $this->getJson('/api/v1/products?per_page=10')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.slug', $product->slug);

        $this->getJson('/api/v1/products/'.$product->slug)
            ->assertOk()
            ->assertJsonPath('data.name', 'Kablosuz Mekanik Klavye');

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->getJson('/api/v1/docs')
            ->assertOk()
            ->assertJsonPath('openapi', '3.0.3');
    }

    public function test_standard_error_format_for_auth_validation_not_found_and_policy(): void
    {
        $customerA = User::factory()->create();
        $customerA->assignRole('customer');
        $customerB = User::factory()->create();
        $customerB->assignRole('customer');

        $orderOfB = Order::query()->create([
            'user_id' => $customerB->id,
            'order_number' => 'ORD-B-SECRET',
            'idempotency_key' => 'b-secret-1',
            'address' => ['city' => 'Ankara'],
            'subtotal' => '200.00',
            'discount' => '0.00',
            'shipping' => '29.90',
            'total' => '229.90',
            'payment_status' => 'odendi',
        ]);

        // 401
        $this->getJson('/api/v1/cart')
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');

        // 404
        $this->getJson('/api/v1/products/olmayan-urun-slug')
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'NOT_FOUND');

        // 422
        $this->postJson('/api/v1/auth/login', ['email' => 'gecersiz'])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        // 403 (OrderPolicy)
        $tokenA = $customerA->createToken('test')->plainTextToken;
        $this->withToken($tokenA)
            ->getJson('/api/v1/orders/'.$orderOfB->order_number)
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'FORBIDDEN');
    }

    public function test_api_login_rate_limiting_blocks_after_five_attempts(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'brute@pazaryeri.com',
                'password' => 'wrong-password',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => 'brute@pazaryeri.com',
            'password' => 'wrong-password',
        ])
            ->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'TOO_MANY_REQUESTS');
    }

    /**
     * @return array{0: Product, 1: ProductVariant}
     */
    private function createApprovedProductVariant(string $name, string $slug, int $stock): array
    {
        $sellerUser = User::factory()->create();
        $sellerUser->assignRole('seller');

        $seller = Seller::query()->create([
            'user_id' => $sellerUser->id,
            'store_name' => 'API Mağaza',
            'slug' => 'api-magaza-'.$sellerUser->id,
            'tax_number' => '1234567890',
            'iban' => 'TR000000000000000000000001',
            'status' => Seller::STATUS_APPROVED,
            'commission_rate' => '10.00',
        ]);

        $category = Category::query()->create([
            'name' => 'Elektronik',
            'slug' => 'elektronik-'.$sellerUser->id,
            'commission_rate' => '8.00',
            'sort' => 1,
        ]);

        $brand = Brand::query()->create([
            'name' => 'TechPro',
            'slug' => 'techpro-'.$sellerUser->id,
        ]);

        $product = Product::query()->create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => $name,
            'slug' => $slug,
            'description' => 'API test ürünü',
            'status' => 'aktif',
        ]);

        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => 'SKU-API-'.$product->id,
            'color' => 'Siyah',
            'size' => 'Standart',
            'price' => '450.00',
            'discount_price' => null,
            'stock' => $stock,
        ]);

        return [$product, $variant];
    }
}
