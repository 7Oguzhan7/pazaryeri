<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Storefront\TypoTolerantProductSearchAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\SearchSuggestionRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class SearchSuggestionController extends Controller
{
    public function __invoke(SearchSuggestionRequest $request, TypoTolerantProductSearchAction $typoSearch): JsonResponse
    {
        $search = trim($request->validated('q'));
        $matchedIds = $typoSearch->matchingIds($search, 8);

        $suggestions = Product::query()
            ->storefrontAvailable()
            ->when(
                $matchedIds !== [],
                fn ($query) => $query->whereIn('id', $matchedIds),
                fn ($query) => $query->matchingStorefrontSearch($search),
            )
            ->with(['brand:id,name', 'category:id,name'])
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'brand_id', 'category_id', 'name', 'slug'])
            ->map(fn (Product $product): array => [
                'name' => $product->name,
                'brand' => $product->brand?->name,
                'category' => $product->category?->name,
                'slug' => $product->slug,
            ]);

        return response()->json($suggestions);
    }
}
