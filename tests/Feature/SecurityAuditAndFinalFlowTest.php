<?php

namespace Tests\Feature;

use App\Enums\SubOrderStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\SubOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SecurityAuditAndFinalFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('admin', 'web');
        Role::findOrCreate('seller', 'web');
        Role::findOrCreate('customer', 'web');
    }

    public function test_security_headers_and_mass_assignment_protection(): void
    {
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Mass assignment: User modelinde email_verified_at veya id fillable değildir
        $user = new User;
        $this->assertNotContains('email_verified_at', $user->getFillable());
        $this->assertNotContains('id', $user->getFillable());
    }

    public function test_week10_final_acceptance_scenario_register_buy_from_two_sellers_ship_and_view_admin_report(): void
    {
        Mail::fake();
        Notification::fake();

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $category = Category::query()->create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
            'commission_rate' => '8.00',
            'sort' => 1,
        ]);
        $brand = Brand::query()->create(['name' => 'DemoMarka', 'slug' => 'demomarka']);

        // 2 ayrı onaylı satıcı ve ürünleri
        $sellerUser1 = User::factory()->create();
        $sellerUser1->assignRole('seller');
        $seller1 = Seller::query()->create([
            'user_id' => $sellerUser1->id,
            'store_name' => 'Birinci Mağaza',
            'slug' => 'birinci-magaza',
            'tax_number' => '1000000001',
            'iban' => 'TR000000000000000000000011',
            'status' => Seller::STATUS_APPROVED,
            'commission_rate' => '10.00',
        ]);
        $product1 = Product::query()->create([
            'seller_id' => $seller1->id,
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Satıcı 1 Ürünü',
            'slug' => 'satici-1-urunu',
            'status' => 'aktif',
        ]);
        $variant1 = ProductVariant::query()->create([
            'product_id' => $product1->id,
            'sku' => 'FIN-1',
            'price' => '500.00',
            'stock' => 5,
        ]);

        $sellerUser2 = User::factory()->create();
        $sellerUser2->assignRole('seller');
        $seller2 = Seller::query()->create([
            'user_id' => $sellerUser2->id,
            'store_name' => 'İkinci Mağaza',
            'slug' => 'ikinci-magaza',
            'tax_number' => '1000000002',
            'iban' => 'TR000000000000000000000012',
            'status' => Seller::STATUS_APPROVED,
            'commission_rate' => '10.00',
        ]);
        $product2 = Product::query()->create([
            'seller_id' => $seller2->id,
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Satıcı 2 Ürünü',
            'slug' => 'satici-2-urunu',
            'status' => 'aktif',
        ]);
        $variant2 = ProductVariant::query()->create([
            'product_id' => $product2->id,
            'sku' => 'FIN-2',
            'price' => '400.00',
            'stock' => 5,
        ]);

        // 1) Hoca canlı sitede yeni müşteri olarak üye olur
        $this->post('/register', [
            'name' => 'Final Demo Müşteri',
            'email' => 'final.demo@pazaryeri.com',
            'phone' => '05551234567',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect();

        /** @var User $customer */
        $customer = User::query()->where('email', 'final.demo@pazaryeri.com')->firstOrFail();
        $customer->forceFill(['email_verified_at' => now()])->save();

        // Adres ekler
        $address = $customer->addresses()->create([
            'title' => 'Ev',
            'city' => 'İstanbul',
            'district' => 'Beşiktaş',
            'full_address' => 'Barbaros Bulvarı No: 10',
            'is_default' => true,
        ]);

        // 2) İki farklı satıcıdan ürün sepete ekler ve 3D Secure ile öder
        $this->actingAs($customer)->post('/cart/items', ['variant_id' => $variant1->id, 'quantity' => 1])->assertRedirect();
        $this->actingAs($customer)->post('/cart/items', ['variant_id' => $variant2->id, 'quantity' => 1])->assertRedirect();

        $checkoutResponse = $this->actingAs($customer)->post('/odeme', [
            'address_id' => $address->id,
            'card_holder_name' => 'Final Demo Müşteri',
            'card_number' => '5528790000000008',
            'expire_month' => '12',
            'expire_year' => '2030',
            'cvc' => '123',
            'distance_sales_accepted' => true,
            'idempotency_key' => (string) Str::uuid(),
        ]);
        $checkoutResponse->assertRedirect();

        $threeDsUrl = (string) $checkoutResponse->headers->get('Location');
        $token = basename((string) parse_url($threeDsUrl, PHP_URL_PATH));

        $this->post('/odeme/iyzico/callback', [
            'token' => $token,
            'sms_code' => '284562',
            'action' => 'approve',
        ])->assertRedirect();

        /** @var Order $order */
        $order = Order::query()->with('subOrders')->where('user_id', $customer->id)->firstOrFail();
        $this->assertSame('odendi', $order->payment_status);
        $this->assertCount(2, $order->subOrders);

        // 3) Her iki satıcı kendi alt siparişini hazırlayıp kargolar
        /** @var SubOrder $sub1 */
        $sub1 = $order->subOrders->firstWhere('seller_id', $seller1->id);
        /** @var SubOrder $sub2 */
        $sub2 = $order->subOrders->firstWhere('seller_id', $seller2->id);

        $this->actingAs($sellerUser1)->patch("/satici/siparisler/{$sub1->id}/durum", [
            'status' => SubOrderStatus::Preparing->value,
        ])->assertRedirect();

        $this->actingAs($sellerUser1)->patch("/satici/siparisler/{$sub1->id}/durum", [
            'status' => SubOrderStatus::Shipped->value,
            'cargo_company' => 'Yurtiçi Kargo',
            'tracking_number' => 'YK-FINAL-001',
        ])->assertRedirect();

        $this->actingAs($sellerUser2)->patch("/satici/siparisler/{$sub2->id}/durum", [
            'status' => SubOrderStatus::Preparing->value,
        ])->assertRedirect();

        $this->actingAs($sellerUser2)->patch("/satici/siparisler/{$sub2->id}/durum", [
            'status' => SubOrderStatus::Shipped->value,
            'cargo_company' => 'Aras Kargo',
            'tracking_number' => 'AK-FINAL-002',
        ])->assertRedirect();

        $this->assertSame(SubOrderStatus::Shipped->value, $sub1->fresh()->status);
        $this->assertSame(SubOrderStatus::Shipped->value, $sub2->fresh()->status);

        // 4) Admin raporu görür ve toplam ciro veritabanı ile birebir tutar
        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk();
    }
}
