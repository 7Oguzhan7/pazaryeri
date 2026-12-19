<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCouponRequest;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CouponController extends Controller
{
    public function index(): Response
    {
        $coupons = Coupon::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->through(fn (Coupon $coupon): array => [
                'id' => $coupon->id,
                'code' => $coupon->code,
                'type' => $coupon->type,
                'value' => (string) $coupon->value,
                'minTotal' => (string) $coupon->min_total,
                'startsAt' => $coupon->starts_at?->format('Y-m-d'),
                'endsAt' => $coupon->ends_at?->format('Y-m-d'),
                'usageLimit' => $coupon->usage_limit,
                'usedCount' => $coupon->used_count,
                'isExpired' => $coupon->ends_at !== null && now()->greaterThan($coupon->ends_at),
                'isLimitFull' => $coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit,
            ]);

        return Inertia::render('Admin/Coupons/Index', [
            'coupons' => $coupons,
        ]);
    }

    public function store(StoreCouponRequest $request): RedirectResponse
    {
        Coupon::query()->create($request->validated());

        return back()->with('status', 'admin-coupon-created');
    }

    public function update(StoreCouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($request->validated());

        return back()->with('status', 'admin-coupon-updated');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return back()->with('status', 'admin-coupon-deleted');
    }
}
