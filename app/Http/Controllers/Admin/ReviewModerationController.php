<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Reviews\ModerateReviewAction;
use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ReviewModerationController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('moderate', Review::class);

        $filter = $request->string('durum')->toString();

        $query = Review::query()
            ->with([
                'user:id,name,email',
                'product:id,name,slug',
                'orderItem.subOrder:id,sub_order_number',
            ])
            ->orderBy('is_approved')
            ->orderByDesc('created_at');

        if ($filter === 'bekleyen') {
            $query->where('is_approved', false);
        } elseif ($filter === 'onayli') {
            $query->where('is_approved', true);
        }

        $reviews = $query
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Review $review): array => [
                'id' => $review->id,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'isApproved' => $review->is_approved,
                'createdAt' => $review->created_at?->format('d.m.Y H:i'),
                'reviewerName' => $review->user?->name ?? 'Müşteri',
                'reviewerEmail' => $review->user?->email ?? '',
                'productName' => $review->product?->name ?? 'Ürün',
                'productSlug' => $review->product?->slug,
                'subOrderNumber' => $review->orderItem?->subOrder?->sub_order_number,
            ]);

        return Inertia::render('Admin/Reviews/Index', [
            'activeFilter' => $filter,
            'pendingCount' => Review::query()->where('is_approved', false)->count(),
            'approvedCount' => Review::query()->where('is_approved', true)->count(),
            'reviews' => $reviews,
        ]);
    }

    public function approve(Review $review, ModerateReviewAction $moderate): RedirectResponse
    {
        Gate::authorize('moderate', $review);
        $moderate->approve($review);

        return back()->with('status', 'review-approved');
    }

    public function destroy(Review $review, ModerateReviewAction $moderate): RedirectResponse
    {
        Gate::authorize('moderate', $review);
        $moderate->destroy($review);

        return back()->with('status', 'review-deleted');
    }
}
