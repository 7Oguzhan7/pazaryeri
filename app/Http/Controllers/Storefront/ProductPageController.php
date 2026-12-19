<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Checkout\IyzicoInstallmentCalculatorAction;
use App\Actions\Storefront\BuildStorefrontProductQuery;
use App\Actions\Storefront\GetAlsoBoughtProductsAction;
use App\Enums\SubOrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductCardResource;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductQuestion;
use App\Models\Review;
use App\Models\Seller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductPageController extends Controller
{
    public function __invoke(
        Request $request,
        string $slug,
        BuildStorefrontProductQuery $productQuery,
        GetAlsoBoughtProductsAction $alsoBoughtAction,
        IyzicoInstallmentCalculatorAction $installmentCalculator,
    ): Response {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('status', 'aktif')
            ->whereHas('seller', fn ($query) => $query->where('status', Seller::STATUS_APPROVED))
            ->with([
                'brand:id,name,slug',
                'category:id,parent_id,name,slug',
                'category.parent:id,name,slug',
                'seller:id,user_id,store_name,slug,status',
                'variants' => fn ($query) => $query->orderBy('id'),
                'media',
                'reviews' => fn ($query) => $query
                    ->where('is_approved', true)
                    ->with('user:id,name')
                    ->latest()
                    ->limit(10),
            ])
            ->withAvg(['reviews as average_rating' => fn ($query) => $query->where('is_approved', true)], 'rating')
            ->withCount(['reviews as reviews_count' => fn ($query) => $query->where('is_approved', true)])
            ->firstOrFail();

        $relatedProducts = $productQuery->base()
            ->where('products.category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->orderByDesc('products.created_at')
            ->limit(4)
            ->get();

        $user = $request->user();
        $eligibleOrderItems = [];
        $myReviews = [];

        if ($user && $user->canShop()) {
            $eligibleOrderItems = OrderItem::query()
                ->whereHas('variant', fn ($q) => $q->where('product_id', $product->id))
                ->whereHas('subOrder', function ($q) use ($user): void {
                    $q->where(function ($deliveryQuery): void {
                        $deliveryQuery
                            ->where('status', SubOrderStatus::Delivered->value)
                            ->orWhere(function ($returnedAfterDelivery): void {
                                $returnedAfterDelivery
                                    ->where('status', SubOrderStatus::Returned->value)
                                    ->whereNotNull('delivered_at');
                            });
                    })->whereHas('order', fn ($orderQuery) => $orderQuery
                        ->where('user_id', $user->id)
                        ->where('payment_status', 'odendi'));
                })
                ->whereDoesntHave('review')
                ->with([
                    'variant:id,color,size,sku',
                    'subOrder:id,sub_order_number,delivered_at,updated_at',
                ])
                ->orderByDesc('id')
                ->get()
                ->map(fn (OrderItem $item): array => [
                    'id' => $item->id,
                    'subOrderNumber' => $item->subOrder->sub_order_number,
                    'variantLabel' => collect([$item->variant?->color, $item->variant?->size])->filter()->implode(' / '),
                    'deliveredAt' => ($item->subOrder->delivered_at ?? $item->subOrder->updated_at)?->format('d.m.Y'),
                ])
                ->all();

            $myReviews = Review::query()
                ->where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (Review $review): array => [
                    'id' => $review->id,
                    'rating' => $review->rating,
                    'comment' => $review->comment,
                    'isApproved' => $review->is_approved,
                    'createdAt' => $review->created_at?->format('d.m.Y'),
                ])
                ->all();
        }

        $answeredQuestions = ProductQuestion::query()
            ->where('product_id', $product->id)
            ->whereNotNull('answered_at')
            ->with('user:id,name')
            ->latest('answered_at')
            ->limit(15)
            ->get()
            ->map(fn (ProductQuestion $q): array => [
                'id' => $q->id,
                'question' => $q->question,
                'answer' => $q->answer,
                'askerName' => $q->user?->name ?? 'Müşteri',
                'askedAt' => $q->created_at?->format('d.m.Y'),
                'answeredAt' => $q->answered_at?->format('d.m.Y'),
            ])
            ->all();

        $firstInStockVariant = $product->variants->firstWhere('stock', '>', 0) ?? $product->variants->first();
        $installments = $firstInStockVariant
            ? $installmentCalculator->handle($firstInStockVariant->active_price)
            : [];

        $alsoBoughtProducts = $alsoBoughtAction->handle($product, 4);

        return Inertia::render('Storefront/Products/Show', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'description' => $product->description,
                'brandName' => $product->brand?->name,
                'brandSlug' => $product->brand?->slug,
                'categoryName' => $product->category->name,
                'categorySlug' => $product->category->slug,
                'parentCategoryName' => $product->category->parent?->name,
                'parentCategorySlug' => $product->category->parent?->slug,
                'sellerName' => $product->seller->store_name,
                'sellerSlug' => $product->seller->slug,
                'averageRating' => round((float) ($product->average_rating ?? 0), 1),
                'reviewCount' => (int) $product->reviews_count,
                'images' => $this->images($product),
                'variants' => $product->variants->map(fn ($variant): array => [
                    'id' => $variant->id,
                    'sku' => $variant->sku,
                    'color' => $variant->color,
                    'size' => $variant->size,
                    'price' => $variant->price,
                    'discountPrice' => $variant->discount_price,
                    'activePrice' => $variant->active_price,
                    'stock' => $variant->stock,
                ])->all(),
                'reviews' => $product->reviews->map(fn ($review): array => [
                    'rating' => $review->rating,
                    'comment' => $review->comment,
                    'reviewer' => $review->user->name,
                    'createdAt' => $review->created_at->toDateString(),
                ])->all(),
            ],
            'relatedProducts' => ProductCardResource::collection($relatedProducts)->resolve(),
            'alsoBoughtProducts' => $alsoBoughtProducts,
            'questions' => $answeredQuestions,
            'installments' => $installments,
            'canAddToCart' => $user === null || $user->canShop(),
            'canUploadImages' => $user?->can('uploadMedia', $product) ?? false,
            'canReview' => $eligibleOrderItems !== [],
            'eligibleOrderItems' => $eligibleOrderItems,
            'myReviews' => $myReviews,
        ]);
    }

    /**
     * @return array<int, array{id: int, url: string, previewUrl: string}>
     */
    private function images(Product $product): array
    {
        return $product->media
            ->filter(function ($media): bool {
                if ($media->collection_name !== 'products') {
                    return false;
                }

                $publicUrl = $media->getCustomProperty('public_url');
                if (is_string($publicUrl) && $publicUrl !== '') {
                    return true;
                }

                if (! empty($media->generated_conversions)) {
                    return true;
                }

                return is_file($media->getPath());
            })
            ->map(function ($media): array {
                $publicUrl = $media->getCustomProperty('public_url');
                if (is_string($publicUrl) && $publicUrl !== '') {
                    return [
                        'id' => $media->id,
                        'url' => $publicUrl,
                        'previewUrl' => $publicUrl,
                    ];
                }

                $preview = $media->hasGeneratedConversion('preview')
                    ? $media->getUrl('preview')
                    : $media->getUrl();

                $thumbnail = $media->hasGeneratedConversion('thumb')
                    ? $media->getUrl('thumb')
                    : $media->getUrl();

                return [
                    'id' => $media->id,
                    'url' => $thumbnail,
                    'previewUrl' => $preview,
                ];
            })
            ->values()
            ->all();
    }
}
