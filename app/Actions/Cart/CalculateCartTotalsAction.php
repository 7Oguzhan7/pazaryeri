<?php

namespace App\Actions\Cart;

class CalculateCartTotalsAction
{
    public const FREE_SHIPPING_THRESHOLD_CENTS = 30000; // 300.00 TL

    public const SELLER_SHIPPING_FEE_CENTS = 4990; // 49.90 TL

    /**
     * Pure kuruş-exact cart calculation without floating-point errors or framework dependencies.
     *
     * @param  array<int, array{
     *     id?: int,
     *     sellerId: int,
     *     sellerName: string,
     *     sellerSlug?: string,
     *     unitPrice: string,
     *     quantity: int,
     *     meta?: array<string, mixed>
     * }>  $items
     * @param  array{
     *     code: string,
     *     type: string,
     *     value: string,
     *     minTotal?: string
     * }|null  $coupon
     * @return array{
     *     items: array<int, array<string, mixed>>,
     *     sellerGroups: array<int, array{
     *         sellerId: int,
     *         sellerName: string,
     *         sellerSlug: string,
     *         subtotal: string,
     *         shippingCost: string,
     *         freeShippingThreshold: string,
     *         remainingForFreeShipping: string,
     *         hasFreeShipping: bool,
     *         items: array<int, array<string, mixed>>
     *     }>,
     *     subtotal: string,
     *     shippingTotal: string,
     *     discountAmount: string,
     *     grandTotal: string,
     *     cartCount: int
     * }
     */
    public function handle(array $items, ?array $coupon = null): array
    {
        $subtotalCents = 0;
        $cartCount = 0;
        $groupedCents = [];
        $flatItems = [];

        foreach ($items as $item) {
            $quantity = max(0, (int) $item['quantity']);
            if ($quantity === 0) {
                continue;
            }

            $unitPriceCents = $this->amountToCents((string) $item['unitPrice']);
            $lineTotalCents = $unitPriceCents * $quantity;
            $subtotalCents += $lineTotalCents;
            $cartCount += $quantity;

            $formattedItem = [
                ...($item['meta'] ?? []),
                'id' => $item['id'] ?? null,
                'sellerId' => (int) $item['sellerId'],
                'sellerName' => (string) $item['sellerName'],
                'sellerSlug' => (string) ($item['sellerSlug'] ?? ''),
                'unitPrice' => $this->formatCents($unitPriceCents),
                'quantity' => $quantity,
                'lineTotal' => $this->formatCents($lineTotalCents),
            ];

            $flatItems[] = $formattedItem;

            $sellerId = (int) $item['sellerId'];
            if (! isset($groupedCents[$sellerId])) {
                $groupedCents[$sellerId] = [
                    'sellerId' => $sellerId,
                    'sellerName' => (string) $item['sellerName'],
                    'sellerSlug' => (string) ($item['sellerSlug'] ?? ''),
                    'subtotalCents' => 0,
                    'items' => [],
                ];
            }

            $groupedCents[$sellerId]['subtotalCents'] += $lineTotalCents;
            $groupedCents[$sellerId]['items'][] = $formattedItem;
        }

        $shippingTotalCents = 0;
        $sellerGroups = [];

        foreach ($groupedCents as $group) {
            $sellerSubtotalCents = $group['subtotalCents'];
            $hasFreeShipping = $sellerSubtotalCents >= self::FREE_SHIPPING_THRESHOLD_CENTS;
            $shippingCostCents = $hasFreeShipping ? 0 : self::SELLER_SHIPPING_FEE_CENTS;
            $remainingCents = $hasFreeShipping
                ? 0
                : (self::FREE_SHIPPING_THRESHOLD_CENTS - $sellerSubtotalCents);

            $shippingTotalCents += $shippingCostCents;

            $sellerGroups[] = [
                'sellerId' => $group['sellerId'],
                'sellerName' => $group['sellerName'],
                'sellerSlug' => $group['sellerSlug'],
                'subtotal' => $this->formatCents($sellerSubtotalCents),
                'shippingCost' => $this->formatCents($shippingCostCents),
                'freeShippingThreshold' => $this->formatCents(self::FREE_SHIPPING_THRESHOLD_CENTS),
                'remainingForFreeShipping' => $this->formatCents($remainingCents),
                'hasFreeShipping' => $hasFreeShipping,
                'items' => $group['items'],
            ];
        }

        $discountCents = $this->calculateDiscountCents($subtotalCents, $coupon);
        $grandTotalCents = max(0, ($subtotalCents - $discountCents) + $shippingTotalCents);

        return [
            'items' => $flatItems,
            'sellerGroups' => array_values($sellerGroups),
            'subtotal' => $this->formatCents($subtotalCents),
            'shippingTotal' => $this->formatCents($shippingTotalCents),
            'discountAmount' => $this->formatCents($discountCents),
            'grandTotal' => $this->formatCents($grandTotalCents),
            'cartCount' => $cartCount,
        ];
    }

    /**
     * @param  array{code: string, type: string, value: string, minTotal?: string}|null  $coupon
     */
    private function calculateDiscountCents(int $subtotalCents, ?array $coupon): int
    {
        if ($coupon === null || $subtotalCents <= 0) {
            return 0;
        }

        $minTotalCents = isset($coupon['minTotal'])
            ? $this->amountToCents((string) $coupon['minTotal'])
            : 0;

        if ($minTotalCents > 0 && $subtotalCents < $minTotalCents) {
            return 0;
        }

        if ($coupon['type'] === 'yuzde') {
            $basisPoints = $this->amountToCents((string) $coupon['value']); // 20.00% -> 2000
            $rawDiscount = (int) round(($subtotalCents * $basisPoints) / 10000);

            return min($subtotalCents, max(0, $rawDiscount));
        }

        if ($coupon['type'] === 'tutar') {
            $fixedCents = $this->amountToCents((string) $coupon['value']);

            return min($subtotalCents, max(0, $fixedCents));
        }

        return 0;
    }

    public function amountToCents(string $amount): int
    {
        $normalized = ltrim(trim($amount), '+');
        if ($normalized === '' || str_starts_with($normalized, '-')) {
            return 0;
        }

        [$whole, $fraction] = array_pad(explode('.', $normalized, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    public function formatCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
