<?php

namespace App\Actions\Seller;

use App\Models\Product;

class DeleteSellerProductAction
{
    public function handle(Product $product): string
    {
        if ($product->orderItems()->exists()) {
            $product->update(['status' => 'pasif']);

            return 'seller-product-kept-for-order-history';
        }

        $product->delete();

        return 'seller-product-deleted';
    }
}
