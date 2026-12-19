<?php

namespace App\Http\Resources;

use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ProductCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $variants = $this->resource->relationLoaded('variants')
            ? $this->resource->variants
            : collect();
        $cheapestVariant = $variants
            ->sortBy(fn (ProductVariant $variant): float => (float) $variant->active_price)
            ->first();

        $activePrice = $cheapestVariant?->active_price;
        $originalPrice = $cheapestVariant
            && (float) $cheapestVariant->active_price < (float) $cheapestVariant->price
                ? $cheapestVariant->price
                : null;

        $discountPercentage = $originalPrice && (float) $originalPrice > 0
            ? (int) round((1 - ((float) $activePrice / (float) $originalPrice)) * 100)
            : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'brandName' => $this->resource->relationLoaded('brand') ? $this->brand?->name : null,
            'brandSlug' => $this->resource->relationLoaded('brand') ? $this->brand?->slug : null,
            'sellerName' => $this->resource->relationLoaded('seller') ? $this->seller?->store_name : null,
            'sellerSlug' => $this->resource->relationLoaded('seller') ? $this->seller?->slug : null,
            'image' => $this->imageUrl(),
            'price' => $activePrice,
            'originalPrice' => $originalPrice,
            'discountPercentage' => $discountPercentage,
            'averageRating' => round((float) ($this->average_rating ?? 0), 1),
            'reviewCount' => (int) ($this->reviews_count ?? 0),
            'soldUnits' => (int) ($this->sold_units ?? 0),
        ];
    }

    private function imageUrl(): ?string
    {
        if (! $this->resource->relationLoaded('media')) {
            return null;
        }

        /** @var Media|null $media */
        $media = $this->resource->media->first(
            fn (Media $item): bool => $item->collection_name === 'products',
        );

        if (! $media) {
            return null;
        }

        $publicUrl = $media->getCustomProperty('public_url');
        if (is_string($publicUrl) && $publicUrl !== '') {
            return $publicUrl;
        }

        if ($media->hasGeneratedConversion('thumb')) {
            return $media->getUrl('thumb');
        }

        if (! empty($media->generated_conversions)) {
            return $media->getUrl();
        }

        return is_file($media->getPath()) ? $media->getUrl() : null;
    }
}
