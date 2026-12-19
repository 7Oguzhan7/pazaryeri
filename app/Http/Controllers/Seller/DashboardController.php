<?php

namespace App\Http\Controllers\Seller;

use App\Actions\Seller\BuildSellerFinancialReportAction;
use App\Enums\ReturnStatus;
use App\Enums\SubOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\OrderReturn;
use App\Models\ProductVariant;
use App\Models\SubOrder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        BuildSellerFinancialReportAction $financialReport,
    ): Response {
        $user = $request->user();
        $user->loadMissing('seller');
        $seller = $user->seller;

        $products = $seller
            ->products()
            ->with(['category:id,name', 'variants:id,product_id,stock'])
            ->orderByDesc('created_at')
            ->get(['id', 'category_id', 'name', 'slug', 'status'])
            ->map(fn ($product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'status' => $product->status,
                'categoryName' => $product->category->name,
                'stock' => $product->variants->sum('stock'),
            ]);

        $totalStock = (int) ProductVariant::query()
            ->whereHas('product', fn ($query) => $query->where('seller_id', $seller->id))
            ->sum('stock');

        $totalSubOrders = SubOrder::query()->where('seller_id', $seller->id)->count();
        $pendingSubOrders = SubOrder::query()
            ->where('seller_id', $seller->id)
            ->whereIn('status', [SubOrderStatus::PendingApproval->value, SubOrderStatus::Preparing->value])
            ->count();
        $pendingReturns = OrderReturn::query()
            ->where('status', ReturnStatus::Requested->value)
            ->whereHas('orderItem.subOrder', fn ($q) => $q->where('seller_id', $seller->id))
            ->count();

        $report = $financialReport->handle($seller);

        return Inertia::render('Seller/Dashboard', [
            'storeName' => $seller->store_name,
            'commissionRate' => $seller->commission_rate,
            'stats' => [
                'totalProducts' => $products->count(),
                'activeProducts' => $products->where('status', 'aktif')->count(),
                'passiveProducts' => $products->where('status', 'pasif')->count(),
                'totalStock' => $totalStock,
                'totalSubOrders' => $totalSubOrders,
                'pendingSubOrders' => $pendingSubOrders,
                'pendingReturns' => $pendingReturns,
            ],
            'financials' => $report['financials'],
            'monthlyPayouts' => $report['monthlyPayouts'],
            'products' => $products->take(8)->values(),
            'storeUrl' => route('sellers.show', $seller->slug),
        ]);
    }
}
