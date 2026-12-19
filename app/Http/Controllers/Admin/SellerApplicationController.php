<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\ReviewSellerApplicationAction;
use App\Http\Controllers\Controller;
use App\Models\Seller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SellerApplicationController extends Controller
{
    public function index(): Response
    {
        $applications = Seller::query()
            ->where('status', Seller::STATUS_PENDING)
            ->with('user:id,name,email')
            ->orderBy('created_at')
            ->paginate(20)
            ->through(fn (Seller $seller): array => [
                'id' => $seller->id,
                'storeName' => $seller->store_name,
                'taxNumber' => $seller->tax_number,
                'iban' => $seller->iban,
                'applicantName' => $seller->user->name,
                'applicantEmail' => $seller->user->email,
                'createdAt' => $seller->created_at?->format('d.m.Y H:i'),
            ]);

        return Inertia::render('Admin/SellerApplications/Index', [
            'applications' => $applications,
        ]);
    }

    public function approve(Request $request, Seller $seller, ReviewSellerApplicationAction $review): RedirectResponse
    {
        abort_unless($seller->status === Seller::STATUS_PENDING, 404);
        $review->approve($seller);

        if ($request->boolean('from_sellers')) {
            return redirect()
                ->route('admin.sellers.index')
                ->with('status', 'seller-application-approved');
        }

        return redirect()
            ->route('admin.seller-applications.index')
            ->with('status', 'seller-application-approved');
    }

    public function reject(Request $request, Seller $seller, ReviewSellerApplicationAction $review): RedirectResponse
    {
        abort_unless($seller->status === Seller::STATUS_PENDING, 404);
        $review->reject($seller);

        if ($request->boolean('from_sellers')) {
            return redirect()
                ->route('admin.sellers.index')
                ->with('status', 'seller-application-rejected');
        }

        return redirect()
            ->route('admin.seller-applications.index')
            ->with('status', 'seller-application-rejected');
    }
}
