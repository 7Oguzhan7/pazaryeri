<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Storefront\BuildStorefrontProductQuery;
use App\Actions\Storefront\GetProductFilterOptions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\CatalogFilterRequest;
use App\Models\Category;
use Inertia\Inertia;
use Inertia\Response;

class CategoryPageController extends Controller
{
    public function __invoke(
        CatalogFilterRequest $request,
        string $slug,
        GetProductFilterOptions $filterOptions,
        BuildStorefrontProductQuery $productQuery,
    ): Response {
        $category = Category::query()
            ->with([
                'parent:id,name,slug',
                'children:id,parent_id,name,slug,sort',
            ])
            ->where('slug', $slug)
            ->firstOrFail();

        $categoryIds = [$category->id, ...$category->children->pluck('id')->all()];
        $sort = $request->catalogSort();
        $filters = $request->catalogFilters();
        $filters['category'] = null;

        $query = $productQuery->base()
            ->whereIn('products.category_id', $categoryIds)
            ->withStorefrontFilters($filters);

        $productQuery->applySort($query, $sort);

        return Inertia::render('Storefront/Categories/Show', [
            'category' => [
                'name' => $category->name,
                'slug' => $category->slug,
                'parent' => $category->parent
                    ? [
                        'name' => $category->parent->name,
                        'slug' => $category->parent->slug,
                    ]
                    : null,
                'children' => $category->children->map(fn (Category $child): array => [
                    'name' => $child->name,
                    'slug' => $child->slug,
                ]),
            ],
            'sort' => $sort,
            'filters' => [
                'category' => null,
                'brand' => $filters['brand'],
                'min' => $filters['min'],
                'max' => $filters['max'],
                'color' => $filters['color'],
                'size' => $filters['size'],
                'rating' => $filters['rating'],
            ],
            'filterOptions' => $filterOptions->handle(),
            'products' => $productQuery->paginate($query, 24),
        ]);
    }
}
