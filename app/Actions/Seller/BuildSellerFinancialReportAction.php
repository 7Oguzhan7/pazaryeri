<?php

namespace App\Actions\Seller;

use App\Actions\Orders\CalculateCommissionAction;
use App\Models\Seller;
use App\Models\SellerPayout;
use App\Models\SubOrder;

class BuildSellerFinancialReportAction
{
    public function __construct(
        private readonly CalculateCommissionAction $money,
    ) {}

    /**
     * @return array{
     *     financials: array{
     *         grossRevenue: string,
     *         commissionTotal: string,
     *         netEarnings: string,
     *         activeSubOrderCount: int
     *     },
     *     monthlyPayouts: list<array{
     *         period: string,
     *         subOrderCount: int,
     *         gross: string,
     *         commission: string,
     *         net: string,
     *         isPaid: bool,
     *         paidAt: ?string
     *     }>
     * }
     */
    public function handle(Seller $seller): array
    {
        $paidSubOrders = SubOrder::query()
            ->where('seller_id', $seller->id)
            ->whereNotIn('status', ['iptal', 'iade'])
            ->whereHas('order', fn ($q) => $q->where('payment_status', 'odendi'))
            ->orderByDesc('created_at')
            ->get(['id', 'subtotal', 'commission_amount', 'seller_amount', 'created_at']);

        $totalGrossCents = 0;
        $totalCommissionCents = 0;
        $totalNetCents = 0;
        $byPeriod = [];

        foreach ($paidSubOrders as $subOrder) {
            $grossCents = $this->money->amountToCents((string) $subOrder->subtotal);
            $commissionCents = $this->money->amountToCents((string) $subOrder->commission_amount);
            $netCents = $this->money->amountToCents((string) $subOrder->seller_amount);

            $totalGrossCents += $grossCents;
            $totalCommissionCents += $commissionCents;
            $totalNetCents += $netCents;

            $period = ($subOrder->created_at ?? now())->format('Y-m');
            if (! isset($byPeriod[$period])) {
                $byPeriod[$period] = [
                    'period' => $period,
                    'subOrderCount' => 0,
                    'grossCents' => 0,
                    'commissionCents' => 0,
                    'netCents' => 0,
                ];
            }

            $byPeriod[$period]['subOrderCount']++;
            $byPeriod[$period]['grossCents'] += $grossCents;
            $byPeriod[$period]['commissionCents'] += $commissionCents;
            $byPeriod[$period]['netCents'] += $netCents;
        }

        $recordedPayouts = SellerPayout::query()
            ->where('seller_id', $seller->id)
            ->orderByDesc('period')
            ->get()
            ->keyBy('period');

        $allPeriods = array_unique([
            ...array_keys($byPeriod),
            ...$recordedPayouts->keys()->all(),
        ]);
        rsort($allPeriods);

        $monthlyPayouts = [];
        foreach ($allPeriods as $period) {
            /** @var SellerPayout|null $payoutRecord */
            $payoutRecord = $recordedPayouts->get($period);

            if (isset($byPeriod[$period])) {
                $bucket = $byPeriod[$period];
                $monthlyPayouts[] = [
                    'period' => $period,
                    'subOrderCount' => $bucket['subOrderCount'],
                    'gross' => $this->money->formatCents($bucket['grossCents']),
                    'commission' => $this->money->formatCents($bucket['commissionCents']),
                    'net' => $this->money->formatCents($bucket['netCents']),
                    'isPaid' => $payoutRecord?->paid_at !== null,
                    'paidAt' => $payoutRecord?->paid_at?->format('d.m.Y H:i'),
                ];
            } elseif ($payoutRecord !== null) {
                $monthlyPayouts[] = [
                    'period' => $period,
                    'subOrderCount' => 0,
                    'gross' => (string) $payoutRecord->gross,
                    'commission' => (string) $payoutRecord->commission,
                    'net' => (string) $payoutRecord->net,
                    'isPaid' => $payoutRecord->paid_at !== null,
                    'paidAt' => $payoutRecord->paid_at?->format('d.m.Y H:i'),
                ];
            }
        }

        return [
            'financials' => [
                'grossRevenue' => $this->money->formatCents($totalGrossCents),
                'commissionTotal' => $this->money->formatCents($totalCommissionCents),
                'netEarnings' => $this->money->formatCents($totalNetCents),
                'activeSubOrderCount' => $paidSubOrders->count(),
            ],
            'monthlyPayouts' => $monthlyPayouts,
        ];
    }
}
