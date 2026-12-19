<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SubOrder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'payment_status' => $this->payment_status,
            'subtotal' => (string) $this->subtotal,
            'discount' => (string) $this->discount,
            'shipping' => (string) $this->shipping,
            'total' => (string) $this->total,
            'coupon_code' => $this->coupon_code,
            'address' => $this->address,
            'created_at' => $this->created_at?->toIso8601String(),
            'sub_orders' => $this->whenLoaded('subOrders', fn (): array => $this->subOrders->map(
                static fn (SubOrder $subOrder): array => [
                    'id' => $subOrder->id,
                    'sub_order_number' => $subOrder->sub_order_number,
                    'status' => $subOrder->status,
                    'cargo_company' => $subOrder->cargo_company,
                    'tracking_number' => $subOrder->tracking_number,
                    'subtotal' => (string) $subOrder->subtotal,
                    'shipping_cost' => (string) $subOrder->shipping_cost,
                    'seller' => $subOrder->relationLoaded('seller') && $subOrder->seller ? [
                        'id' => $subOrder->seller->id,
                        'store_name' => $subOrder->seller->store_name,
                        'slug' => $subOrder->seller->slug,
                    ] : null,
                    'items' => $subOrder->relationLoaded('items')
                        ? $subOrder->items->map(static fn (OrderItem $item): array => [
                            'id' => $item->id,
                            'variant_id' => $item->variant_id,
                            'product_name' => $item->product_name,
                            'price' => (string) $item->price,
                            'quantity' => (int) $item->quantity,
                        ])->values()->all()
                        : [],
                ],
            )->values()->all()),
        ];
    }
}
