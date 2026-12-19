<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Orders\CalculateCommissionAction;
use App\Http\Controllers\Controller;
use App\Models\Seller;
use App\Models\SubOrder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SellerController extends Controller
{
    public function index(Request $request, CalculateCommissionAction $money): Response
    {
        $statusFilter = $request->string('durum')->toString();
        $search = trim($request->string('q')->toString());

        $query = Seller::query()
            ->with([
                'user:id,name,email,phone',
                'subOrders' => fn ($sq) => $sq
                    ->whereNotIn('status', ['iptal', 'iade'])
                    ->whereHas('order', fn ($oq) => $oq->where('payment_status', 'odendi'))
                    ->select(['id', 'seller_id', 'subtotal', 'commission_amount', 'seller_amount']),
            ])
            ->withCount('products')
            ->orderByRaw("CASE WHEN status = 'beklemede' THEN 0 WHEN status = 'onayli' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at');

        if (in_array($statusFilter, [Seller::STATUS_PENDING, Seller::STATUS_APPROVED, Seller::STATUS_REJECTED], true)) {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('store_name', 'like', "%{$search}%")
                    ->orWhere('tax_number', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $sellers = $query
            ->paginate(20)
            ->withQueryString()
            ->through(function (Seller $seller) use ($money): array {
                $grossCents = 0;
                $commissionCents = 0;
                $netCents = 0;

                foreach ($seller->subOrders as $subOrder) {
                    /** @var SubOrder $subOrder */
                    $grossCents += $money->amountToCents((string) $subOrder->subtotal);
                    $commissionCents += $money->amountToCents((string) $subOrder->commission_amount);
                    $netCents += $money->amountToCents((string) $subOrder->seller_amount);
                }

                return [
                    'id' => $seller->id,
                    'storeName' => $seller->store_name,
                    'slug' => $seller->slug,
                    'taxNumber' => $seller->tax_number,
                    'iban' => $seller->iban,
                    'status' => $seller->status,
                    'commissionRate' => (string) $seller->commission_rate,
                    'ownerName' => $seller->user?->name ?? '—',
                    'ownerEmail' => $seller->user?->email ?? '—',
                    'productsCount' => $seller->products_count,
                    'paidSubOrdersCount' => $seller->subOrders->count(),
                    'grossSales' => $money->formatCents($grossCents),
                    'commissionTotal' => $money->formatCents($commissionCents),
                    'netPayout' => $money->formatCents($netCents),
                    'createdAt' => $seller->created_at?->format('d.m.Y H:i'),
                ];
            });

        return Inertia::render('Admin/Sellers/Index', [
            'filters' => [
                'durum' => $statusFilter,
                'q' => $search,
            ],
            'counts' => [
                'all' => Seller::query()->count(),
                'pending' => Seller::query()->where('status', Seller::STATUS_PENDING)->count(),
                'approved' => Seller::query()->where('status', Seller::STATUS_APPROVED)->count(),
                'rejected' => Seller::query()->where('status', Seller::STATUS_REJECTED)->count(),
            ],
            'sellers' => $sellers,
        ]);
    }
}
