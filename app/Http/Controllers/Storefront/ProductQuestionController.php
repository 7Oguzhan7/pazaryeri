<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StoreProductQuestionRequest;
use App\Models\Product;
use App\Models\ProductQuestion;
use App\Models\Seller;
use Illuminate\Http\RedirectResponse;

class ProductQuestionController extends Controller
{
    public function store(StoreProductQuestionRequest $request, string $slug): RedirectResponse
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('status', 'aktif')
            ->whereHas('seller', fn ($query) => $query->where('status', Seller::STATUS_APPROVED))
            ->firstOrFail();

        ProductQuestion::query()->create([
            'product_id' => $product->id,
            'user_id' => $request->user()->id,
            'seller_id' => $product->seller_id,
            'question' => trim($request->validated('question')),
        ]);

        return back()->with('status', 'product-question-submitted');
    }
}
