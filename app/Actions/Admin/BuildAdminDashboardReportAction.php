<?php

namespace App\Actions\Admin;

use App\Actions\Orders\CalculateCommissionAction;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\Seller;
use App\Models\SubOrder;
use App\Models\User;

class BuildAdminDashboardReportAction
{
    public function __construct(
        private readonly CalculateCommissionAction $money,
    ) {}

    /**
     * @return array{
     *     stats: array<string, mixed>,
     *     topProducts: list<array<string, mixed>>,
     *     last30DaysSales: list<array{date: string, label: string, revenue: string, orderCount: int}>,
     *     maxDailyRevenue: string
     * }
     */
    public function handle(): array
    {
        $todayStart = now()->startOfDay();
        $thirtyDaysStart = now()->copy()->subDays(29)->startOfDay();

        // Kabul Kriteri 1: Admin panelindeki toplam ciro ile veritabanındaki ödenmiş siparişlerin toplamı birebir tutar.
        $paidOrders = Order::query()
            ->where('payment_status', 'odendi')
            ->get(['id', 'total', 'created_at']);

        $totalRevenueCents = 0;
        $todayRevenueCents = 0;
        $todayPaidOrdersCount = 0;
        $dailyBuckets = [];

        for ($offset = 29; $offset >= 0; $offset--) {
            $day = now()->copy()->subDays($offset);
            $key = $day->format('Y-m-d');
            $dailyBuckets[$key] = [
                'date' => $key,
                'label' => $day->format('d.m'),
                'revenueCents' => 0,
                'orderCount' => 0,
            ];
        }

        foreach ($paidOrders as $order) {
            $cents = $this->money->amountToCents((string) $order->total);
            $totalRevenueCents += $cents;

            if ($order->created_at && $order->created_at->greaterThanOrEqualTo($todayStart)) {
                $todayRevenueCents += $cents;
                $todayPaidOrdersCount++;
            }

            if ($order->created_at && $order->created_at->greaterThanOrEqualTo($thirtyDaysStart)) {
                $dayKey = $order->created_at->format('Y-m-d');
                if (isset($dailyBuckets[$dayKey])) {
                    $dailyBuckets[$dayKey]['revenueCents'] += $cents;
                    $dailyBuckets[$dayKey]['orderCount']++;
                }
            }
        }

        $activePaidSubOrders = SubOrder::query()
            ->whereNotIn('status', ['iptal', 'iade'])
            ->whereHas('order', fn ($q) => $q->where('payment_status', 'odendi'))
            ->get(['id', 'commission_amount']);

        $totalCommissionCents = 0;
        foreach ($activePaidSubOrders as $subOrder) {
            $totalCommissionCents += $this->money->amountToCents((string) $subOrder->commission_amount);
        }

        $maxDailyCents = 0;
        $last30DaysSales = [];
        foreach ($dailyBuckets as $bucket) {
            if ($bucket['revenueCents'] > $maxDailyCents) {
                $maxDailyCents = $bucket['revenueCents'];
            }
            $last30DaysSales[] = [
                'date' => $bucket['date'],
                'label' => $bucket['label'],
                'revenue' => $this->money->formatCents($bucket['revenueCents']),
                'orderCount' => $bucket['orderCount'],
            ];
        }

        // En çok satan 10 ürün (ödenmiş ve iptal/iade edilmemiş alt siparişlerden)
        $soldItems = OrderItem::query()
            ->whereHas('subOrder', function ($q): void {
                $q->whereNotIn('status', ['iptal', 'iade'])
                    ->whereHas('order', fn ($oq) => $oq->where('payment_status', 'odendi'));
            })
            ->with([
                'variant.product:id,seller_id,category_id,name,slug',
                'variant.product.seller:id,store_name',
                'variant.product.category:id,name,commission_rate',
            ])
            ->get();

        $aggregatedProducts = [];
        foreach ($soldItems as $item) {
            $product = $item->variant?->product;
            $key = $product ? 'p:'.$product->id : 'n:'.$item->product_name;

            if (! isset($aggregatedProducts[$key])) {
                $aggregatedProducts[$key] = [
                    'productId' => $product?->id,
                    'productName' => $product?->name ?? $item->product_name,
                    'productSlug' => $product?->slug,
                    'sellerName' => $product?->seller?->store_name ?? '—',
                    'categoryName' => $product?->category?->name ?? '—',
                    'commissionRate' => (string) ($product?->category?->commission_rate ?? '10.00'),
                    'soldUnits' => 0,
                    'grossCents' => 0,
                ];
            }

            $aggregatedProducts[$key]['soldUnits'] += $item->quantity;
            $aggregatedProducts[$key]['grossCents'] += $this->money->amountToCents((string) $item->price) * $item->quantity;
        }

        usort($aggregatedProducts, static function (array $a, array $b): int {
            return $b['soldUnits'] <=> $a['soldUnits']
                ?: $b['grossCents'] <=> $a['grossCents'];
        });

        $topProducts = array_map(
            fn (array $row): array => [
                'productId' => $row['productId'],
                'productName' => $row['productName'],
                'productSlug' => $row['productSlug'],
                'sellerName' => $row['sellerName'],
                'categoryName' => $row['categoryName'],
                'commissionRate' => $row['commissionRate'],
                'soldUnits' => $row['soldUnits'],
                'grossSales' => $this->money->formatCents($row['grossCents']),
            ],
            array_slice($aggregatedProducts, 0, 10),
        );

        return [
            'stats' => [
                'totalRevenue' => $this->money->formatCents($totalRevenueCents),
                'todayRevenue' => $this->money->formatCents($todayRevenueCents),
                'totalCommission' => $this->money->formatCents($totalCommissionCents),
                'todayOrdersCount' => $todayPaidOrdersCount,
                'paidOrdersCount' => $paidOrders->count(),
                'totalOrders' => Order::query()->count(),
                'todayNewUsers' => User::query()->where('created_at', '>=', $todayStart)->count(),
                'last7DaysNewUsers' => User::query()->where('created_at', '>=', now()->subDays(7))->count(),
                'totalUsers' => User::query()->count(),
                'approvedSellers' => Seller::query()->where('status', Seller::STATUS_APPROVED)->count(),
                'pendingApplications' => Seller::query()->where('status', Seller::STATUS_PENDING)->count(),
                'pendingReviews' => Review::query()->where('is_approved', false)->count(),
                'totalCategories' => Category::query()->count(),
                'totalBrands' => Brand::query()->count(),
                'totalCoupons' => Coupon::query()->count(),
                'totalBanners' => Banner::query()->count(),
                'activeProducts' => Product::query()->where('status', 'aktif')->count(),
            ],
            'topProducts' => $topProducts,
            'last30DaysSales' => $last30DaysSales,
            'maxDailyRevenue' => $this->money->formatCents($maxDailyCents),
        ];
    }
}
