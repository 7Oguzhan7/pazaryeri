<?php

namespace App\Actions\Reviews;

use App\Enums\SubOrderStatus;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateProductReviewAction
{
    public function handle(
        User $user,
        Product $product,
        int $rating,
        string $comment,
        ?int $orderItemId = null,
    ): Review {
        return DB::transaction(function () use ($user, $product, $rating, $comment, $orderItemId): Review {
            $query = OrderItem::query()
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
                ->orderByDesc('id')
                ->lockForUpdate();

            if ($orderItemId !== null) {
                $query->whereKey($orderItemId);
            }

            $eligibleItem = $query->first();

            if (! $eligibleItem) {
                throw ValidationException::withMessages([
                    'comment' => 'Yalnızca satın alıp teslim aldığınız ve henüz değerlendirmediğiniz ürünler için yorum yazabilirsiniz.',
                ]);
            }

            return Review::query()->create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'order_item_id' => $eligibleItem->id,
                'rating' => $rating,
                'comment' => $comment,
                'is_approved' => false,
            ]);
        });
    }
}
