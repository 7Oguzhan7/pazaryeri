<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Reviews\CreateProductReviewAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StoreProductReviewRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;

class ProductReviewController extends Controller
{
    public function store(
        StoreProductReviewRequest $request,
        Product $product,
        CreateProductReviewAction $createReview,
    ): RedirectResponse {
        $validated = $request->validated();

        $createReview->handle(
            user: $request->user(),
            product: $product,
            rating: (int) $validated['rating'],
            comment: $validated['comment'],
            orderItemId: isset($validated['order_item_id']) ? (int) $validated['order_item_id'] : null,
        );

        return back()->with('status', 'review-submitted-for-approval');
    }
}
