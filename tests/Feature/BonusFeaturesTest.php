<?php

namespace Tests\Feature;

use App\Actions\Checkout\IyzicoInstallmentCalculatorAction;
use App\Actions\Seller\SaveSellerProductAction;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductQuestion;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\SubOrder;
use App\Models\User;
use App\Notifications\FavoriteProductPriceDroppedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BonusFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('admin', 'web');
        Role::findOrCreate('seller', 'web');
        Role::findOrCreate('customer', 'web');
    }

    public function test_bonus1_customer_asks_question_and_only_owning_seller_can_answer(): void
    {
        [$sellerUser, $seller, $product] = $this->createProductFixture('Bonus Kulaklık', 'bonus-kulaklik', '1000.00');
        [$otherSellerUser] = $this->createProductFixture('Diğer Ürün', 'diger-urun', '500.00');

        $customer = User::factory()->create();
        $customer->assignRole('customer');

        // Müşteri soru sorar
        $this->actingAs($customer)
            ->post("/urun/{$product->slug}/sorular", [
                'question' => 'Bu kulaklıkta aktif gürültü engelleme özelliği var mı?',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'product-question-submitted');

        $question = ProductQuestion::query()->firstOrFail();
        $this->assertNull($question->answered_at);

        // Başka satıcı cevaplayamaz (403)
        $this->actingAs($otherSellerUser)
            ->patch("/satici/sorular/{$question->id}/cevapla", [
                'answer' => 'Yetkisiz cevap denemesi.',
            ])
            ->assertForbidden();

        // Ürün sahibi satıcı cevaplar
        $this->actingAs($sellerUser)
            ->patch("/satici/sorular/{$question->id}/cevapla", [
                'answer' => 'Evet, 40dB aktif gürültü engelleme mevcuttur.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'seller-question-answered');

        // Cevaplanan soru ürün sayfasında görünür
        $this->get("/urun/{$product->slug}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Storefront/Products/Show')
                ->has('questions', 1)
                ->where('questions.0.answer', 'Evet, 40dB aktif gürültü engelleme mevcuttur.'));
    }

    public function test_bonus2_and_bonus4_also_bought_recommendations_and_installment_table(): void
    {
        [, $seller, $productA, $variantA] = $this->createProductFixture('Ana Ürün A', 'ana-urun-a', '1200.00');
        [, , $productB, $variantB] = $this->createProductFixture('Birlikte Alınan B', 'birlikte-alinan-b', '350.00');

        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $order = Order::query()->create([
            'user_id' => $customer->id,
            'order_number' => 'ORD-ALSO-1',
            'idempotency_key' => 'idem-also-1',
            'address' => ['city' => 'İstanbul'],
            'subtotal' => '1550.00',
            'discount' => '0.00',
            'shipping' => '0.00',
            'total' => '1550.00',
            'payment_status' => 'odendi',
        ]);

        $subOrder = $order->subOrders()->create([
            'seller_id' => $seller->id,
            'sub_order_number' => 'ORD-ALSO-1-S1',
            'status' => 'teslim_edildi',
            'subtotal' => '1550.00',
            'shipping_cost' => '0.00',
            'commission_amount' => '155.00',
            'seller_amount' => '1395.00',
        ]);

        $subOrder->items()->create([
            'variant_id' => $variantA->id,
            'product_name' => $productA->name,
            'price' => '1200.00',
            'quantity' => 1,
        ]);
        $subOrder->items()->create([
            'variant_id' => $variantB->id,
            'product_name' => $productB->name,
            'price' => '350.00',
            'quantity' => 1,
        ]);

        $installments = app(IyzicoInstallmentCalculatorAction::class)->handle('1200.00');
        $this->assertCount(4, $installments);
        $this->assertSame('400.00', $installments[0]['options'][2]['monthlyPrice']); // 3 taksit peşin fiyatına

        $this->get("/urun/{$productA->slug}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Storefront/Products/Show')
                ->where('alsoBoughtProducts.0.slug', 'birlikte-alinan-b')
                ->has('installments', 4));
    }

    public function test_bonus3_price_drop_notifies_users_who_favorited_product(): void
    {
        Notification::fake();

        [, , $product, $variant] = $this->createProductFixture('İndirim Takip Ürünü', 'indirim-takip', '2000.00');
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $customer->favorites()->attach($product->id);

        app(SaveSellerProductAction::class)->update($product, [
            'category_id' => $product->category_id,
            'brand_id' => $product->brand_id,
            'name' => $product->name,
            'description' => $product->description,
            'variants' => [
                [
                    'id' => $variant->id,
                    'sku' => $variant->sku,
                    'color' => $variant->color,
                    'size' => $variant->size,
                    'price' => '2000.00',
                    'discount_price' => '1499.90',
                    'stock' => $variant->stock,
                ],
            ],
        ]);

        Notification::assertSentTo(
            $customer,
            FavoriteProductPriceDroppedNotification::class,
            fn (FavoriteProductPriceDroppedNotification $n): bool => $n->oldPrice === '2000.00' && $n->newPrice === '1499.90',
        );
    }

    public function test_bonus5_seller_can_download_valid_pdf_invoice_for_own_sub_order(): void
    {
        [$sellerUser, $seller, $product, $variant] = $this->createProductFixture('Fatura Ürünü', 'fatura-urunu', '800.00');
        [$otherSellerUser] = $this->createProductFixture('Başka Ürün', 'baska-urun', '300.00');

        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $order = Order::query()->create([
            'user_id' => $customer->id,
            'order_number' => 'ORD-INV-1',
            'idempotency_key' => 'idem-inv-1',
            'address' => ['recipient_name' => 'Test Alıcı', 'city' => 'Ankara', 'district' => 'Çankaya', 'full_address' => 'Atatürk Bulvarı No: 5'],
            'subtotal' => '800.00',
            'discount' => '0.00',
            'shipping' => '0.00',
            'total' => '800.00',
            'payment_status' => 'odendi',
        ]);

        /** @var SubOrder $subOrder */
        $subOrder = $order->subOrders()->create([
            'seller_id' => $seller->id,
            'sub_order_number' => 'ORD-INV-1-S1',
            'status' => 'hazirlaniyor',
            'subtotal' => '800.00',
            'shipping_cost' => '0.00',
            'commission_amount' => '80.00',
            'seller_amount' => '720.00',
        ]);

        $subOrder->items()->create([
            'variant_id' => $variant->id,
            'product_name' => $product->name,
            'price' => '800.00',
            'quantity' => 1,
        ]);

        // Başka satıcı indiremez (403)
        $this->actingAs($otherSellerUser)
            ->get("/satici/siparisler/{$subOrder->id}/fatura")
            ->assertForbidden();

        // Kendi satıcısı geçerli PDF indirir
        $response = $this->actingAs($sellerUser)
            ->get("/satici/siparisler/{$subOrder->id}/fatura");

        $response
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-1.4', (string) $response->getContent());
        $this->assertStringContainsString('ORD-INV-1-S1', (string) $response->getContent());
    }

    public function test_bonus6_multilingual_locale_switcher_switches_between_tr_and_en(): void
    {
        $this->post('/dil/en')->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));

        $this->post('/dil/tr')->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('locale', 'tr'));
    }

    /**
     * @return array{0: User, 1: Seller, 2: Product, 3: ProductVariant}
     */
    private function createProductFixture(string $name, string $slug, string $price): array
    {
        $sellerUser = User::factory()->create();
        $sellerUser->assignRole('seller');

        $seller = Seller::query()->create([
            'user_id' => $sellerUser->id,
            'store_name' => 'Bonus Mağaza '.$sellerUser->id,
            'slug' => 'bonus-magaza-'.$sellerUser->id,
            'tax_number' => '55566677'.str_pad((string) $sellerUser->id, 2, '0', STR_PAD_LEFT),
            'iban' => 'TR000000000000000000009999',
            'status' => Seller::STATUS_APPROVED,
            'commission_rate' => '10.00',
        ]);

        $category = Category::query()->firstOrCreate(
            ['slug' => 'bonus-kategori'],
            ['name' => 'Elektronik', 'commission_rate' => '10.00', 'sort' => 1],
        );
        $brand = Brand::query()->firstOrCreate(
            ['slug' => 'bonus-marka'],
            ['name' => 'BonusMarka'],
        );

        $product = Product::query()->create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => $name,
            'slug' => $slug,
            'description' => 'Bonus özellik test ürünü',
            'status' => 'aktif',
        ]);

        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => 'SKU-B-'.$product->id,
            'color' => 'Siyah',
            'size' => 'Standart',
            'price' => $price,
            'discount_price' => null,
            'stock' => 10,
        ]);

        return [$sellerUser, $seller, $product, $variant];
    }
}
