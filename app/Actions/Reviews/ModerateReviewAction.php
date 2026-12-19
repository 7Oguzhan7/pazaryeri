<?php

namespace App\Actions\Reviews;

use App\Actions\Storefront\StorefrontCache;
use App\Models\Review;

class ModerateReviewAction
{
    public function approve(Review $review): Review
    {
        $review->update(['is_approved' => true]);
        StorefrontCache::flush();

        return $review;
    }

    public function destroy(Review $review): void
    {
        $review->delete();
        StorefrontCache::flush();
    }
}
