<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FavoriteManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_toggle_favorite_and_view_favorites_page(): void
    {
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->assignRole(Role::findOrCreate('customer', 'web'));
        $product = $this->createActiveProduct();

        $this->actingAs($customer)
            ->post(route('favorites.toggle', $product))
            ->assertRedirect();

        $this->assertDatabaseHas('favorites', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($customer)
            ->get(route('account.favorites.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account/Favorites')
                ->where('favorites.total', 1)
                ->where('favorites.data.0.slug', $product->slug));

        $this->actingAs($customer)
            ->post(route('favorites.toggle', $product))
            ->assertRedirect();

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_guest_is_redirected_to_login_when_toggling_favorite(): void
    {
        $product = $this->createActiveProduct();

        $this->post(route('favorites.toggle', $product))
            ->assertRedirect(route('login'));
    }

    public function test_seller_cannot_use_customer_favorites(): void
    {
        $sellerUser = User::factory()->create(['email_verified_at' => now()]);
        $sellerUser->assignRole(Role::findOrCreate('seller', 'web'));
        $product = $this->createActiveProduct();

        $this->actingAs($sellerUser)
            ->post(route('favorites.toggle', $product))
            ->assertForbidden();
    }

    private function createActiveProduct(): Product
    {
        $sellerUser = User::factory()->create(['email_verified_at' => now()]);
        $sellerUser->assignRole(Role::findOrCreate('seller', 'web'));
        $seller = Seller::query()->create([
            'user_id' => $sellerUser->id,
            'store_name' => 'Favori Mağaza',
            'slug' => 'favori-magaza',
            'tax_number' => '1234567890',
            'iban' => 'TR120006200000000000000001',
            'status' => Seller::STATUS_APPROVED,
        ]);

        $category = Category::query()->create([
            'name' => 'Moda',
            'slug' => 'moda',
            'sort' => 1,
        ]);

        $product = Product::query()->create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name' => 'Favori Ürün',
            'slug' => 'favori-urun',
            'status' => 'aktif',
        ]);

        $product->variants()->create([
            'sku' => 'FAV-SKU-1',
            'price' => '299.00',
            'stock' => 10,
        ]);

        return $product;
    }
}
