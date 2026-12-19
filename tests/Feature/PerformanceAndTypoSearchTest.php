<?php

namespace Tests\Feature;

use App\Actions\Storefront\StorefrontCache;
use App\Jobs\GenerateAdminSalesReportJob;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PerformanceAndTypoSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('admin', 'web');
        Role::findOrCreate('seller', 'web');
        Role::findOrCreate('customer', 'web');
    }

    public function test_home_page_executes_fewer_than_15_queries_with_1000_products(): void
    {
        $sellerUser = User::factory()->create();
        $sellerUser->assignRole('seller');

        $seller = Seller::query()->create([
            'user_id' => $sellerUser->id,
            'store_name' => 'Performans Mağaza',
            'slug' => 'performans-magaza',
            'tax_number' => '9876543210',
            'iban' => 'TR000000000000000000000002',
            'status' => Seller::STATUS_APPROVED,
            'commission_rate' => '10.00',
        ]);

        $category = Category::query()->create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
            'commission_rate' => '8.00',
            'sort' => 1,
        ]);

        $brand = Brand::query()->create([
            'name' => 'PerfBrand',
            'slug' => 'perfbrand',
        ]);

        $now = now()->toDateTimeString();
        $productRows = [];
        for ($i = 1; $i <= 1000; $i++) {
            $productRows[] = [
                'seller_id' => $seller->id,
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'name' => "Performans Ürünü #{$i}",
                'slug' => "performans-urunu-{$i}",
                'description' => '1000 ürünlü performans testi',
                'status' => 'aktif',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($productRows, 250) as $chunk) {
            DB::table('products')->insert($chunk);
        }

        $productIds = DB::table('products')->pluck('id')->all();
        $variantRows = [];
        foreach ($productIds as $idx => $productId) {
            $variantRows[] = [
                'product_id' => $productId,
                'sku' => 'PERF-SKU-'.($idx + 1),
                'color' => 'Siyah',
                'size' => 'Standart',
                'price' => '299.90',
                'discount_price' => null,
                'stock' => 10,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($variantRows, 250) as $chunk) {
            DB::table('product_variants')->insert($chunk);
        }

        $this->assertSame(1000, Product::count());

        // 1) İlk istek (cold cache) bile N+1 olmadan 15'ten az sorguda açılır
        StorefrontCache::flush();
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get('/')->assertOk();

        $coldQueries = count(DB::getQueryLog());
        $this->assertLessThan(15, $coldQueries, "Ana sayfa 1.000 ürünle {$coldQueries} sorgu çalıştırdı (hedef < 15).");

        // 2) Önbellek ısındıktan sonra (warm cache) sorgu sayısı dramatik şekilde düşer
        DB::flushQueryLog();
        $this->get('/')->assertOk();
        $warmQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThan(5, $warmQueries);
    }

    public function test_storefront_cache_is_invalidated_when_product_changes(): void
    {
        $sellerUser = User::factory()->create();
        $sellerUser->assignRole('seller');
        $seller = Seller::query()->create([
            'user_id' => $sellerUser->id,
            'store_name' => 'Cache Mağaza',
            'slug' => 'cache-magaza',
            'tax_number' => '1112223334',
            'iban' => 'TR000000000000000000000003',
            'status' => Seller::STATUS_APPROVED,
            'commission_rate' => '10.00',
        ]);
        $category = Category::query()->create(['name' => 'Moda', 'slug' => 'moda', 'commission_rate' => '15.00', 'sort' => 1]);
        $brand = Brand::query()->create(['name' => 'CacheBrand', 'slug' => 'cachebrand']);

        $product = Product::query()->create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'İlk İsim',
            'slug' => 'ilk-isim',
            'status' => 'aktif',
        ]);
        ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => 'CACHE-1',
            'price' => '100.00',
            'stock' => 5,
        ]);

        // Önbelleği doldur
        $this->get('/')->assertOk();
        $this->assertTrue(Cache::has('storefront.home_new_arrivals'));
        $this->assertTrue(Cache::has('storefront.categories_tree'));

        // Ürün güncellenince cache otomatik temizlenmeli
        $product->update(['name' => 'Güncellenmiş İsim']);

        $this->assertFalse(Cache::has('storefront.home_new_arrivals'));
        $this->assertFalse(Cache::has('storefront.categories_tree'));
    }

    public function test_typo_tolerant_search_finds_products_on_storefront_and_api(): void
    {
        $sellerUser = User::factory()->create();
        $sellerUser->assignRole('seller');
        $seller = Seller::query()->create([
            'user_id' => $sellerUser->id,
            'store_name' => 'Spor Mağaza',
            'slug' => 'spor-magaza',
            'tax_number' => '2223334445',
            'iban' => 'TR000000000000000000000004',
            'status' => Seller::STATUS_APPROVED,
            'commission_rate' => '10.00',
        ]);
        $category = Category::query()->create(['name' => 'Spor Ayakkabı', 'slug' => 'spor-ayakkabi', 'commission_rate' => '12.00', 'sort' => 1]);
        $brand = Brand::query()->create(['name' => 'Samsung', 'slug' => 'samsung']);

        $product = Product::query()->create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Air Zoom Pegasus Koşu Ayakkabısı',
            'slug' => 'air-zoom-pegasus-kosu-ayakkabisi',
            'status' => 'aktif',
        ]);
        ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => 'TYPO-1',
            'price' => '2499.00',
            'stock' => 10,
        ]);

        // Yazım hatalı aramalar: "pegassus" ve "samsng"
        $this->getJson('/api/v1/products?q=pegassus')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.slug', 'air-zoom-pegasus-kosu-ayakkabisi');

        $this->getJson('/arama/oneri?q=samsng')
            ->assertOk()
            ->assertJsonPath('0.slug', 'air-zoom-pegasus-kosu-ayakkabisi');
    }

    public function test_admin_can_queue_background_sales_report_job(): void
    {
        Queue::fake();

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->post('/admin/reports/queue')
            ->assertRedirect()
            ->assertSessionHas('status', 'admin-report-queued');

        Queue::assertPushed(GenerateAdminSalesReportJob::class);

        // Job gerçek çalıştırıldığında CSV raporu oluşturur
        Storage::fake('local');
        $job = new GenerateAdminSalesReportJob($admin->id, null, 'reports/test-rapor.csv');
        $path = app()->call([$job, 'handle']);

        Storage::disk('local')->assertExists($path);
    }
}
