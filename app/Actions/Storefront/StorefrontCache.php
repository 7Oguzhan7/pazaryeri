<?php

namespace App\Actions\Storefront;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class StorefrontCache
{
    private const TTL_SECONDS = 900;

    private const KEYS = [
        'storefront.categories_tree',
        'storefront.featured_categories',
        'storefront.active_banners',
        'storefront.filter_options',
        'storefront.home_best_sellers',
        'storefront.home_new_arrivals',
        TypoTolerantProductSearchAction::CACHE_KEY,
    ];

    /**
     * @return array<int, array{id: int, name: string, slug: string, children: array<int, array{id: int, name: string, slug: string}>}>
     */
    public function categoriesTree(): array
    {
        return Cache::remember('storefront.categories_tree', self::TTL_SECONDS, function (): array {
            return Category::query()
                ->select(['id', 'name', 'slug', 'sort'])
                ->whereNull('parent_id')
                ->with(['children' => fn ($query) => $query
                    ->select(['id', 'parent_id', 'name', 'slug', 'sort'])
                    ->orderBy('sort')
                    ->orderBy('name')])
                ->orderBy('sort')
                ->orderBy('name')
                ->get()
                ->map(fn (Category $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'children' => $category->children
                        ->map(fn (Category $child): array => [
                            'id' => $child->id,
                            'name' => $child->name,
                            'slug' => $child->slug,
                        ])
                        ->all(),
                ])
                ->all();
        });
    }

    /**
     * @return array<int, array{id: int, name: string, slug: string, active_products_count: int}>
     */
    public function featuredCategories(): array
    {
        return Cache::remember('storefront.featured_categories', self::TTL_SECONDS, function (): array {
            return Category::query()
                ->whereHas('products', fn ($query) => $query->storefrontAvailable())
                ->withCount(['products as active_products_count' => fn ($query) => $query->storefrontAvailable()])
                ->orderByDesc('active_products_count')
                ->orderBy('sort')
                ->limit(6)
                ->get(['id', 'name', 'slug'])
                ->map(fn (Category $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'active_products_count' => (int) $category->active_products_count,
                ])
                ->all();
        });
    }

    /**
     * @return array<int, array{id: int, title: string, url: ?string, imageUrl: ?string}>
     */
    public function activeBanners(): array
    {
        return Cache::remember('storefront.active_banners', self::TTL_SECONDS, function (): array {
            return Banner::query()
                ->where('is_active', true)
                ->orderBy('sort')
                ->orderBy('id')
                ->get()
                ->map(fn (Banner $banner): array => [
                    'id' => $banner->id,
                    'title' => $banner->title,
                    'url' => $banner->url,
                    'imageUrl' => $this->resolveBannerImageUrl($banner->image),
                ])
                ->all();
        });
    }

    /**
     * @return array{categories: array<int, array{id: int, name: string, slug: string}>, brands: array<int, array{id: int, name: string, slug: string}>, colors: list<string>, sizes: list<string>}
     */
    public function filterOptions(): array
    {
        return Cache::remember('storefront.filter_options', self::TTL_SECONDS, function (): array {
            return [
                'categories' => Category::query()
                    ->whereHas('products', fn ($query) => $query->storefrontAvailable())
                    ->orderBy('name')
                    ->get(['id', 'name', 'slug'])
                    ->map(fn (Category $category): array => [
                        'id' => $category->id,
                        'name' => $category->name,
                        'slug' => $category->slug,
                    ])
                    ->all(),
                'brands' => Brand::query()
                    ->whereHas('products', fn ($query) => $query->storefrontAvailable())
                    ->orderBy('name')
                    ->get(['id', 'name', 'slug'])
                    ->map(fn (Brand $brand): array => [
                        'id' => $brand->id,
                        'name' => $brand->name,
                        'slug' => $brand->slug,
                    ])
                    ->all(),
                'colors' => ProductVariant::query()
                    ->whereHas('product', fn ($query) => $query->storefrontAvailable())
                    ->where('stock', '>', 0)
                    ->whereNotNull('color')
                    ->where('color', '!=', '')
                    ->distinct()
                    ->orderBy('color')
                    ->pluck('color')
                    ->all(),
                'sizes' => ProductVariant::query()
                    ->whereHas('product', fn ($query) => $query->storefrontAvailable())
                    ->where('stock', '>', 0)
                    ->whereNotNull('size')
                    ->where('size', '!=', '')
                    ->distinct()
                    ->orderBy('size')
                    ->pluck('size')
                    ->all(),
            ];
        });
    }

    public static function flush(): void
    {
        foreach (self::KEYS as $key) {
            Cache::forget($key);
        }
    }

    private function resolveBannerImageUrl(?string $image): ?string
    {
        if (! $image) {
            return null;
        }

        if (str_starts_with($image, '/') || str_starts_with($image, 'images/')) {
            return '/'.ltrim($image, '/');
        }

        return Storage::disk('public')->exists($image)
            ? Storage::disk('public')->url($image)
            : null;
    }
}
