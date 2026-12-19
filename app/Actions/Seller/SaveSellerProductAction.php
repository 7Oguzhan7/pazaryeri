<?php

namespace App\Actions\Seller;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Notifications\FavoriteProductPriceDroppedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class SaveSellerProductAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Seller $seller, array $data): Product
    {
        return DB::transaction(function () use ($seller, $data): Product {
            $product = $seller->products()->create([
                'category_id' => $data['category_id'],
                'brand_id' => $data['brand_id'] ?? null,
                'name' => $data['name'],
                'slug' => $this->uniqueProductSlug($data['name']),
                'description' => $data['description'] ?? null,
                'status' => 'aktif',
            ]);

            foreach ($data['variants'] as $variant) {
                $product->variants()->create($this->variantAttributes($variant));
            }

            return $product;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Product $product, array $data): Product
    {
        $previousLowestPrice = $this->lowestActivePrice($product);

        $updatedProduct = DB::transaction(function () use ($product, $data): Product {
            $product->update([
                'category_id' => $data['category_id'],
                'brand_id' => $data['brand_id'] ?? null,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
            ]);

            foreach ($data['variants'] as $variant) {
                $attributes = $this->variantAttributes($variant);

                if (isset($variant['id'])) {
                    $product->variants()->whereKey($variant['id'])->update($attributes);
                } else {
                    $product->variants()->create($attributes);
                }
            }

            return $product;
        });

        $updatedProduct->load('variants');
        $newLowestPrice = $this->lowestActivePrice($updatedProduct);

        // Bonus: Fiyat düşünce ürünü favoriye ekleyen tüm kullanıcılara kuyruklu e-posta + bildirim gönder
        if ($previousLowestPrice !== null && $newLowestPrice !== null && $newLowestPrice < $previousLowestPrice) {
            $favoritedUsers = $updatedProduct->favoritedBy()->get();

            if ($favoritedUsers->isNotEmpty()) {
                Notification::send(
                    $favoritedUsers,
                    new FavoriteProductPriceDroppedNotification(
                        product: $updatedProduct,
                        oldPrice: number_format($previousLowestPrice, 2, '.', ''),
                        newPrice: number_format($newLowestPrice, 2, '.', ''),
                    ),
                );
            }
        }

        return $updatedProduct;
    }

    private function lowestActivePrice(Product $product): ?float
    {
        $product->loadMissing('variants');

        $prices = $product->variants
            ->map(static fn (ProductVariant $variant): float => (float) $variant->active_price)
            ->filter(static fn (float $price): bool => $price > 0);

        return $prices->isNotEmpty() ? (float) $prices->min() : null;
    }

    /**
     * @param  array<string, mixed>  $variant
     * @return array<string, mixed>
     */
    private function variantAttributes(array $variant): array
    {
        return [
            'sku' => $variant['sku'],
            'color' => $variant['color'] ?? null,
            'size' => $variant['size'] ?? null,
            'price' => $variant['price'],
            'discount_price' => ($variant['discount_price'] ?? '') !== ''
                ? $variant['discount_price']
                : null,
            'stock' => $variant['stock'],
        ];
    }

    private function uniqueProductSlug(string $name): string
    {
        $baseSlug = Str::slug($name) ?: 'urun';
        $slug = $baseSlug;
        $suffix = 2;

        while (Product::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
