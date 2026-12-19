<?php

namespace App\Http\Controllers\Seller;

use App\Actions\Seller\DeleteSellerProductAction;
use App\Actions\Seller\SaveSellerProductAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\StoreProductRequest;
use App\Http\Requests\Seller\UpdateProductStatusRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $user->loadMissing('seller');

        $products = $user->seller
            ->products()
            ->with(['category:id,name', 'brand:id,name', 'variants:id,product_id,price,discount_price,stock'])
            ->withCount('variants')
            ->orderByDesc('created_at')
            ->paginate(20)
            ->through(function (Product $product): array {
                $minPrice = $product->variants
                    ->sortBy(fn (ProductVariant $variant): float => (float) $variant->active_price)
                    ->first()
                    ?->active_price;

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'status' => $product->status,
                    'categoryName' => $product->category->name,
                    'brandName' => $product->brand?->name,
                    'variantCount' => $product->variants_count,
                    'stock' => $product->variants->sum('stock'),
                    'minPrice' => $minPrice,
                ];
            });

        return Inertia::render('Seller/Products/Index', [
            'products' => $products,
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Product::class);

        return Inertia::render('Seller/Products/Create', [
            'product' => [
                'name' => '',
                'categoryId' => '',
                'brandId' => '',
                'description' => '',
                'variants' => [$this->emptyVariant()],
            ],
            ...$this->formOptions(),
        ]);
    }

    public function store(StoreProductRequest $request, SaveSellerProductAction $saveProduct): RedirectResponse
    {
        $user = $request->user();
        $user->loadMissing('seller');

        $product = $saveProduct->create($user->seller, $request->validated());

        return redirect()
            ->route('seller.products.edit', $product)
            ->with('status', 'seller-product-created');
    }

    public function edit(Product $product): Response
    {
        Gate::authorize('update', $product);
        $product->load('variants');

        return Inertia::render('Seller/Products/Edit', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'categoryId' => $product->category_id,
                'brandId' => $product->brand_id ?? '',
                'description' => $product->description ?? '',
                'variants' => $product->variants->map(fn (ProductVariant $variant): array => [
                    'id' => $variant->id,
                    'sku' => $variant->sku,
                    'color' => $variant->color ?? '',
                    'size' => $variant->size ?? '',
                    'price' => $variant->price,
                    'discount_price' => $variant->discount_price ?? '',
                    'stock' => $variant->stock,
                ])->all(),
            ],
            'productStatus' => $product->status,
            ...$this->formOptions(),
        ]);
    }

    public function update(
        StoreProductRequest $request,
        Product $product,
        SaveSellerProductAction $saveProduct,
    ): RedirectResponse {
        $saveProduct->update($product, $request->validated());

        return redirect()
            ->route('seller.products.edit', $product)
            ->with('status', 'seller-product-updated');
    }

    public function updateStatus(UpdateProductStatusRequest $request, Product $product): RedirectResponse
    {
        $status = $request->validated('status');
        $product->update(['status' => $status]);

        return back()->with('status', $status === 'aktif'
            ? 'seller-product-activated'
            : 'seller-product-deactivated');
    }

    public function destroy(Product $product, DeleteSellerProductAction $deleteProduct): RedirectResponse
    {
        Gate::authorize('delete', $product);
        $status = $deleteProduct->handle($product);

        return redirect()
            ->route('seller.products.index')
            ->with('status', $status);
    }

    /**
     * @return array{categories: array<int, array{id: int, name: string}>, brands: array<int, array{id: int, name: string}>}
     */
    private function formOptions(): array
    {
        return [
            'categories' => Category::query()
                ->with('parent:id,name')
                ->orderBy('sort')
                ->orderBy('name')
                ->get(['id', 'parent_id', 'name'])
                ->map(fn (Category $category): array => [
                    'id' => $category->id,
                    'name' => $category->parent
                        ? "{$category->parent->name} / {$category->name}"
                        : $category->name,
                ])
                ->all(),
            'brands' => Brand::query()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Brand $brand): array => [
                    'id' => $brand->id,
                    'name' => $brand->name,
                ])
                ->all(),
        ];
    }

    /**
     * @return array<string, string|int>
     */
    private function emptyVariant(): array
    {
        return [
            'sku' => '',
            'color' => '',
            'size' => '',
            'price' => '',
            'discount_price' => '',
            'stock' => 0,
        ];
    }
}
