<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $inStockVariants = $this->relationLoaded('variants')
            ? $this->variants->where('stock', '>', 0)
            : collect();

        $lowestVariant = $inStockVariants->sortBy(
            static fn (ProductVariant $variant): float => (float) $variant->active_price,
        )->first();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'status' => $this->status,
            'description' => $this->when(isset($this->description), $this->description),
            'min_price' => $lowestVariant ? (string) $lowestVariant->active_price : null,
            'original_price' => $lowestVariant ? (string) $lowestVariant->price : null,
            'total_stock' => $this->relationLoaded('variants') ? (int) $this->variants->sum('stock') : 0,
            'average_rating' => $this->average_rating !== null ? round((float) $this->average_rating, 1) : null,
            'reviews_count' => (int) ($this->reviews_count ?? 0),
            'brand' => $this->whenLoaded('brand', fn (): ?array => $this->brand ? [
                'id' => $this->brand->id,
                'name' => $this->brand->name,
                'slug' => $this->brand->slug,
            ] : null),
            'category' => $this->whenLoaded('category', fn (): ?array => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ] : null),
            'seller' => $this->whenLoaded('seller', fn (): ?array => $this->seller ? [
                'id' => $this->seller->id,
                'store_name' => $this->seller->store_name,
                'slug' => $this->seller->slug,
            ] : null),
            'variants' => $this->whenLoaded('variants', fn (): array => $this->variants->map(
                static fn (ProductVariant $variant): array => [
                    'id' => $variant->id,
                    'sku' => $variant->sku,
                    'color' => $variant->color,
                    'size' => $variant->size,
                    'price' => (string) $variant->price,
                    'discount_price' => $variant->discount_price !== null ? (string) $variant->discount_price : null,
                    'active_price' => (string) $variant->active_price,
                    'stock' => (int) $variant->stock,
                ],
            )->values()->all()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
