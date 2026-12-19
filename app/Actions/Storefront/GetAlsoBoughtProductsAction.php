<?php

namespace App\Actions\Storefront;

use App\Http\Resources\ProductCardResource;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class GetAlsoBoughtProductsAction
{
    public function __construct(
        private readonly BuildStorefrontProductQuery $productQuery,
    ) {}

    /**
     * Finds products most frequently purchased in the same paid orders ("Bu ürünü alanlar bunları da aldı"),
     * falling back to popular same-category/storefront items when order history is sparse.
     *
     * @return array<int, array<string, mixed>>
     */
    public function handle(Product $product, int $limit = 4): array
    {
        $orderIds = OrderItem::query()
            ->join('product_variants', 'order_items.variant_id', '=', 'product_variants.id')
            ->join('sub_orders', 'order_items.sub_order_id', '=', 'sub_orders.id')
            ->join('orders', 'sub_orders.order_id', '=', 'orders.id')
            ->where('product_variants.product_id', $product->id)
            ->where('orders.payment_status', 'odendi')
            ->distinct()
            ->pluck('orders.id')
            ->all();

        $coPurchasedIds = [];

        if ($orderIds !== []) {
            $coPurchasedIds = DB::table('order_items')
                ->join('product_variants', 'order_items.variant_id', '=', 'product_variants.id')
                ->join('sub_orders', 'order_items.sub_order_id', '=', 'sub_orders.id')
                ->whereIn('sub_orders.order_id', $orderIds)
                ->where('product_variants.product_id', '!=', $product->id)
                ->selectRaw('product_variants.product_id, COUNT(*) as pair_count')
                ->groupBy('product_variants.product_id')
                ->orderByDesc('pair_count')
                ->limit($limit)
                ->pluck('product_variants.product_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
        }

        $products = collect();

        if ($coPurchasedIds !== []) {
            $found = $this->productQuery->base()
                ->whereIn('products.id', $coPurchasedIds)
                ->get()
                ->keyBy('id');

            foreach ($coPurchasedIds as $id) {
                if ($found->has($id)) {
                    $products->push($found->get($id));
                }
            }
        }

        $remaining = $limit - $products->count();
        if ($remaining > 0) {
            $excludeIds = array_merge([$product->id], $products->pluck('id')->all());

            $fallback = $this->productQuery->base()
                ->whereNotIn('products.id', $excludeIds)
                ->orderByRaw('CASE WHEN products.category_id = ? THEN 0 ELSE 1 END', [$product->category_id])
                ->orderByDesc('reviews_count')
                ->orderByDesc('products.id')
                ->limit($remaining)
                ->get();

            $products = $products->concat($fallback);
        }

        return ProductCardResource::collection($products->take($limit))->resolve();
    }
}
